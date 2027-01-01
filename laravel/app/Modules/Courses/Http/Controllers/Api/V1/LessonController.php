<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseSection;
use App\Models\Enrollment;
use Illuminate\Support\Facades\DB;
use App\Models\LessonProgress;
use App\Modules\Courses\Http\Requests\CreateLessonRequest;
use App\Modules\Courses\Http\Requests\UpdateLessonRequest;
use App\Modules\Courses\Support\CourseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LessonController
{
    public function index(Request $request, Course $course): JsonResponse
    {
        CourseAccess::assertReadable($request, $course);

        $manager = CourseAccess::manages($request, $course);
        $lessons = CourseLesson::query()
            ->where('tenant_id', $course->tenant_id)
            ->where('course_id', $course->id)
            ->with('section:id,title,course_id')
            ->when(! $manager, fn ($query) => $query->where('is_published', true)->select(['id', 'tenant_id', 'course_id', 'section_id', 'title', 'slug', 'type', 'duration_minutes', 'sort_order', 'is_free_preview', 'is_published']))
            ->withExists(['progresses as completed' => fn ($query) => $query->where('tenant_id', $course->tenant_id)->where('student_id', $request->user()->id)->where('status', 'completed')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json(['success' => true, 'data' => $lessons]);
    }

    public function store(CreateLessonRequest $request, Course $course): JsonResponse
    {
        CourseAccess::assertManaged($request, $course);
        $section = CourseSection::query()->findOrFail((int) $request->validated('section_id'));
        $this->assertSectionScope($course, $section);

        $isPublished = (bool) $request->validated('is_published', false);
        $lesson = CourseLesson::query()->create([
            'tenant_id' => $course->tenant_id,
            'course_id' => $course->id,
            'section_id' => $section->id,
            'title' => $request->validated('title'),
            'slug' => $request->validated('slug'),
            'type' => $request->validated('type', 'video'),
            'content_json' => $request->validated('content', []),
            'duration_minutes' => (int) $request->validated('duration_minutes', 0),
            'sort_order' => (int) $request->validated('sort_order', 0),
            'is_free_preview' => (bool) $request->validated('is_free_preview', false),
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
        ]);

        return response()->json(['success' => true, 'data' => $lesson], 201);
    }

    public function show(Request $request, CourseLesson $lesson): JsonResponse
    {
        $course = $lesson->course;
        CourseAccess::assertReadable($request, $course);
        abort_unless((int) $lesson->tenant_id === (int) $course->tenant_id, 403);
        if (! CourseAccess::manages($request, $course)) {
            abort_unless($lesson->is_published && ($lesson->is_free_preview || CourseAccess::enrollment($request, $course)), 403, 'Enroll before opening this lesson.');
        }

        return response()->json(['success' => true, 'data' => $lesson->load('section:id,title,course_id')]);
    }

    public function update(UpdateLessonRequest $request, CourseLesson $lesson): JsonResponse
    {
        CourseAccess::assertManaged($request, $lesson->course);
        abort_unless((int) $lesson->tenant_id === (int) $lesson->course->tenant_id, 403);

        $payload = $request->validated();
        if (array_key_exists('section_id', $payload)) {
            $section = CourseSection::query()->findOrFail((int) $payload['section_id']);
            if ((int) $section->course_id !== (int) $lesson->course_id || (int) $section->tenant_id !== (int) $lesson->tenant_id) {
                abort(422, 'Section does not belong to this course.');
            }
        }

        if (array_key_exists('content', $payload)) {
            $payload['content_json'] = $payload['content'];
            unset($payload['content']);
        }

        if (array_key_exists('is_published', $payload)) {
            $payload['published_at'] = (bool) $payload['is_published']
                ? ($lesson->published_at ?? now())
                : null;
        }

        $lesson->fill($payload)->save();

        return response()->json(['success' => true, 'data' => $lesson->fresh()]);
    }

    public function destroy(Request $request, CourseLesson $lesson): JsonResponse
    {
        CourseAccess::assertManaged($request, $lesson->course);
        abort_unless((int) $lesson->tenant_id === (int) $lesson->course->tenant_id, 403);

        $lesson->delete();

        return response()->json(['success' => true, 'message' => 'Lesson deleted successfully']);
    }

    public function duplicate(Request $request, CourseLesson $lesson): JsonResponse
    {
        CourseAccess::assertManaged($request, $lesson->course);
        abort_unless((int) $lesson->tenant_id === (int) $lesson->course->tenant_id, 403);

        $maxSortOrder = CourseLesson::query()
            ->where('tenant_id', $lesson->tenant_id)
            ->where('course_id', $lesson->course_id)
            ->where('section_id', $lesson->section_id)
            ->max('sort_order');

        $baseSlug = $lesson->slug;
        $suffix = 1;
        do {
            $newSlug = "{$baseSlug}-copy-{$suffix}";
            $exists = CourseLesson::query()
                ->where('course_id', $lesson->course_id)
                ->where('slug', $newSlug)
                ->exists();
            $suffix++;
        } while ($exists);

        $copy = CourseLesson::query()->create([
            'tenant_id' => $lesson->tenant_id,
            'course_id' => $lesson->course_id,
            'section_id' => $lesson->section_id,
            'title' => $lesson->title.' (Copy)',
            'slug' => $newSlug,
            'type' => $lesson->type,
            'content_json' => $lesson->content_json,
            'duration_minutes' => $lesson->duration_minutes,
            'sort_order' => (int) $maxSortOrder + 1,
            'is_free_preview' => $lesson->is_free_preview,
            'is_published' => false,
            'published_at' => null,
        ]);

        return response()->json(['success' => true, 'data' => $copy], 201);
    }

    public function complete(Request $request, CourseLesson $lesson): JsonResponse
    {
        $course = $lesson->course;
        CourseAccess::assertTenant($request, $course);
        $tenantId = (int) $course->tenant_id;
        abort_unless((int) $lesson->tenant_id === $tenantId && $course->status === 'published' && $lesson->is_published, 403, 'This lesson is not available.');

        return DB::transaction(function () use ($request, $lesson, $tenantId): JsonResponse {
            $enrollment = Enrollment::query()
                ->where('tenant_id', $tenantId)
                ->where('course_id', $lesson->course_id)
                ->where('student_id', $request->user()->id)
                ->whereIn('status', ['active', 'completed'])
                ->lockForUpdate()
                ->first();

            abort_unless($enrollment, 403, 'You are not enrolled in this course.');

            $progress = LessonProgress::query()->firstOrNew([
                'lesson_id' => $lesson->id,
                'student_id' => $request->user()->id,
            ]);
            abort_if($progress->exists && (int) $progress->tenant_id !== $tenantId, 403);
            if ($progress->status !== 'completed') {
                $progress->fill([
                    'tenant_id' => $tenantId,
                    'status' => 'completed',
                    'completed_at' => now(),
                ])->save();
                $enrollment->recalculateProgressFromLessons();
            }

            return response()->json([
                'success' => true,
                'message' => 'Lesson marked as completed',
                'data' => [
                    'lesson_progress' => $progress,
                    'enrollment' => $enrollment->fresh(),
                ],
            ]);
        });
    }

    private function assertSectionScope(Course $course, CourseSection $section): void
    {
        if ((int) $section->course_id !== (int) $course->id || (int) $section->tenant_id !== (int) $course->tenant_id) {
            abort(403, 'Cross-tenant access is forbidden.');
        }
    }
}
