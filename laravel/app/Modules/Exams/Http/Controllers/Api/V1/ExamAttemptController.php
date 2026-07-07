<?php

declare(strict_types=1);

namespace App\Modules\Exams\Http\Controllers\Api\V1;

use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Modules\Exams\Http\Requests\SubmitExamAttemptRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamAttemptController
{
    public function start(Request $request, Exam $exam): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ((int) $exam->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        if (! $exam->is_published) {
            return response()->json(['success' => false, 'message' => 'Exam is not published.'], 422);
        }

        $enrolled = Enrollment::query()
            ->where('tenant_id', $tenantId)
            ->where('course_id', $exam->course_id)
            ->where('student_id', $request->user()->id)
            ->exists();

        if (! $enrolled) {
            return response()->json(['success' => false, 'message' => 'Enrollment required.'], 403);
        }

        $attemptCount = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('student_id', $request->user()->id)
            ->count();

        if ($attemptCount >= $exam->max_attempts) {
            return response()->json(['success' => false, 'message' => 'Max attempts reached.'], 422);
        }

        $attempt = ExamAttempt::query()->create([
            'tenant_id' => $tenantId,
            'exam_id' => $exam->id,
            'student_id' => $request->user()->id,
            'status' => 'started',
            'score' => 0,
            'answers_json' => [],
            'started_at' => now(),
        ]);

        return response()->json(['success' => true, 'data' => $attempt], 201);
    }

    public function submit(SubmitExamAttemptRequest $request, ExamAttempt $attempt): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ((int) $attempt->tenant_id !== $tenantId || (int) $attempt->student_id !== (int) $request->user()->id) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $answers = $request->validated('answers');

        $questions = ExamQuestion::query()->where('exam_id', $attempt->exam_id)->get();
        $total = $questions->sum('points');
        $score = 0;

        foreach ($questions as $question) {
            $key = (string) $question->id;
            $submitted = $answers[$key] ?? null;
            $correct = $question->correct_answer_json;

            if ($submitted !== null && $correct !== null && $submitted == $correct) {
                $score += (int) $question->points;
            }
        }

        $percent = $total > 0 ? (int) round(($score / $total) * 100) : 0;

        $attempt->forceFill([
            'status' => 'submitted',
            'score' => $percent,
            'answers_json' => $answers,
            'submitted_at' => now(),
        ])->save();

        return response()->json([
            'success' => true,
            'data' => [
                'attempt_id' => $attempt->id,
                'score' => $percent,
                'passed' => $percent >= (int) $attempt->exam->pass_mark,
            ],
        ]);
    }
}
