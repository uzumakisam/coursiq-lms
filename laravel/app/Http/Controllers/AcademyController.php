<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseLesson;
use App\Modules\Courses\Support\CourseAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;

final class AcademyController
{
    private function result(mixed $data): array
    {
        return ['success' => true, 'data' => $data];
    }

    public function studio(Request $request): array
    {
        return $this->result(Course::where('tenant_id', CourseAccess::tenantId($request))
            ->where('instructor_id', $request->user()->id)
            ->withCount(['lessons', 'enrollments'])->latest('id')->get());
    }

    public function save(Request $request): array
    {
        $tenant = CourseAccess::tenantId($request);
        $input = $request->validate([
            'title' => 'required|string|max:160',
            'description' => 'required|string|max:2000',
            'currency' => 'sometimes|in:USD,INR',
            'price_minor' => 'sometimes|integer|min:0|max:99999999',
            'lessons' => 'required|array|list|min:1|max:50',
            'lessons.*.title' => 'required|string|max:160',
            'lessons.*.body' => 'required|string|max:40000',
            'lessons.*.minutes' => 'required|integer|min:1|max:600',
            'minutes' => 'sometimes|integer|min:0|max:180',
            'questions' => 'required|array|list|min:1|max:30',
            'questions.*.prompt' => 'required|string|max:500',
            'questions.*.options' => 'required|array|list|min:2|max:4',
            'questions.*.options.*' => 'required|string|max:250',
            'questions.*.correct' => 'required|integer|min:0|max:3',
        ]);
        foreach ($input['questions'] as $q) {
            abort_unless(isset($q['options'][$q['correct']]) && count(array_unique($q['options'])) === count($q['options']), 422, 'Use distinct options and select a valid answer.');
        }

        return DB::transaction(function () use ($request, $input, $tenant) {
            $course = Course::create([
                'tenant_id' => $tenant, 'instructor_id' => $request->user()->id,
                'title' => $input['title'], 'description' => $input['description'],
                'slug' => Str::slug(Str::limit($input['title'], 60, '')).'-'.Str::uuid(),
                'status' => 'draft', 'price_minor' => $input['price_minor'] ?? 0, 'currency' => $input['currency'] ?? 'USD',
            ]);
            $section = $course->sections()->create(['tenant_id' => $tenant, 'title' => 'Course lessons', 'sort_order' => 1]);
            foreach ($input['lessons'] as $i => $lesson) {
                $course->lessons()->create([
                    'tenant_id' => $tenant, 'section_id' => $section->id,
                    'title' => $lesson['title'], 'slug' => 'lesson-'.($i + 1),
                    'type' => 'text', 'content_json' => ['body' => $lesson['body']],
                    'duration_minutes' => $lesson['minutes'], 'sort_order' => $i + 1,
                    'is_published' => true, 'published_at' => now(),
                ]);
            }
            DB::table('course_finals')->insert(['course_id' => $course->id, 'minutes' => $input['minutes'] ?? 0, 'questions' => json_encode($input['questions'], JSON_THROW_ON_ERROR)]);
            return $this->result($course);
        });
    }

    public function edit(Request $request, Course $course): array
    {
        CourseAccess::assertManaged($request, $course);
        return $this->result($course->load('lessons'));
    }

    public function revise(Request $request, Course $course): array
    {
        CourseAccess::assertManaged($request, $course);
        $data = $request->validate([
            'title' => 'required|string|max:160', 'description' => 'required|string|max:2000',
            'lessons' => 'required|array|list|min:1|max:50',
            'lessons.*.id' => 'required|integer|distinct', 'lessons.*.title' => 'required|string|max:160',
            'lessons.*.body' => 'required|string|max:40000',
            'lessons.*.duration_minutes' => 'required|integer|min:1|max:600',
        ]);
        return DB::transaction(function () use ($course,$data) {
            $locked = Course::whereKey($course->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'draft',409,'Unpublish before editing.');
            $locked->update(['title'=>$data['title'],'description'=>$data['description']]);
            foreach ($data['lessons'] as $row) {
                $lesson = $locked->lessons()->where('tenant_id',$locked->tenant_id)->where('type','text')->findOrFail($row['id']);
                $lesson->update(['title'=>$row['title'],'duration_minutes'=>$row['duration_minutes'],
                    'content_json'=>array_replace($lesson->content_json ?? [],['body'=>$row['body']])]);
            }
            return $this->result($locked);
        });
    }

    private function eligible(Request $request, Course $course)
    {
        CourseAccess::assertReadable($request, $course);
        $enrollment = CourseAccess::enrollment($request, $course);
        abort_unless($enrollment && $course->status === 'published', 403);
        $lessons = CourseLesson::where('tenant_id', $course->tenant_id)->where('course_id', $course->id)->where('is_published', true);
        abort_unless((clone $lessons)->exists() && ! $lessons->whereDoesntHave('progresses', fn ($q) =>
            $q->where('student_id', $request->user()->id)->where('tenant_id', $course->tenant_id)->where('status', 'completed')
        )->exists(), 403, 'Finish all published lessons first.');
        return $enrollment;
    }

    public function finalQuiz(Request $request, Course $course): array
    {
        $enrollment = $this->eligible($request, $course);
        $final = DB::table('course_finals')->where('course_id', $course->id)->first();
        $questions = json_decode($final?->questions ?? '[]', true, 512, JSON_THROW_ON_ERROR);
        $awards = DB::table('course_awards')->where('enrollment_id', $enrollment->id);
        $award = $awards->first();
        $score = null;
        $minutes = (int) ($final?->minutes ?? 0);
        $key = 'final-deadline:'.$enrollment->id;
        $start = $request->isMethod('post') && $request->boolean('start');
        if ($minutes && !$award && $start) {
            Cache::add($key, now()->addMinutes($minutes)->timestamp, $minutes * 60);
        }
        $deadline = Cache::get($key);
        $remaining = max(0, (int)$deadline - now()->timestamp);
        if ($request->isMethod('post') && !$start && ! $award) {
            abort_if($minutes && !$remaining, 422, 'Time expired. Reload the quiz to start another attempt.');
            abort_unless(count($questions), 422, 'No final quiz has been configured.');
            $answers = $request->validate(['answers' => 'required|array|list|size:'.count($questions), 'answers.*' => 'required|integer|min:0|max:3'])['answers'];
            $right = 0;
            foreach ($questions as $i => $question) {
                if ((int) $answers[$i] === (int) $question['correct']) {
                    $right++;
                }
            }
            $score = (int) floor(100 * $right / count($questions));
            if ($score >= 80) {
                DB::table('course_awards')->insertOrIgnore([
                    'id' => (string) Str::uuid(), 'enrollment_id' => $enrollment->id,
                    'score' => $score, 'issued_at' => now(),
                ]);
                $award = $awards->first();
            }
        }

        return $this->result([
            'minutes' => $minutes, 'remaining' => $remaining,
            'questions' => $minutes && !$remaining ? [] : array_map(fn ($q) => ['prompt' => $q['prompt'], 'options' => $q['options']], $questions),
            'score' => $award->score ?? $score,
            'certificate' => $award ? [
                'id' => $award->id, 'issued' => $award->issued_at,
                'name' => $request->user()->first_name.' '.$request->user()->last_name,
                'course' => $course->title,
            ] : null,
        ]);
    }
}
