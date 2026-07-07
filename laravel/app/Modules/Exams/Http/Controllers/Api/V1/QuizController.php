<?php

declare(strict_types=1);

namespace App\Modules\Exams\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\Quiz;
use App\Modules\Exams\Http\Requests\CreateQuizRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizController
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $quizzes = Quiz::query()->where('tenant_id', $tenantId)->with('course:id,title,slug')->latest('id')->get();

        return response()->json(['success' => true, 'data' => $quizzes]);
    }

    public function store(CreateQuizRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $course = Course::query()->findOrFail((int) $request->validated('course_id'));

        if ((int) $course->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $quiz = Quiz::query()->create([
            'tenant_id' => $tenantId,
            'course_id' => $course->id,
            'title' => $request->validated('title'),
            'instructions' => $request->validated('instructions'),
            'pass_mark' => (int) $request->validated('pass_mark', 50),
            'max_attempts' => (int) $request->validated('max_attempts', 1),
            'timer_minutes' => (int) $request->validated('timer_minutes', 30),
            'is_published' => false,
        ]);

        return response()->json(['success' => true, 'data' => $quiz], 201);
    }

    public function publish(Request $request, Quiz $quiz): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ((int) $quiz->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $quiz->forceFill([
            'is_published' => true,
            'published_at' => $quiz->published_at ?? now(),
        ])->save();

        return response()->json(['success' => true, 'data' => $quiz->fresh()]);
    }
}
