<?php

declare(strict_types=1);

namespace App\Modules\Exams\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\Exam;
use App\Modules\Exams\Http\Requests\CreateExamRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamController
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $exams = Exam::query()->where('tenant_id', $tenantId)->with('course:id,title,slug')->latest('id')->get();

        return response()->json(['success' => true, 'data' => $exams]);
    }

    public function store(CreateExamRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $course = Course::query()->findOrFail((int) $request->validated('course_id'));

        if ((int) $course->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $exam = Exam::query()->create([
            'tenant_id' => $tenantId,
            'course_id' => $course->id,
            'title' => $request->validated('title'),
            'description' => $request->validated('description'),
            'duration_minutes' => (int) $request->validated('duration_minutes', 30),
            'max_attempts' => (int) $request->validated('max_attempts', 1),
            'pass_mark' => (int) $request->validated('pass_mark', 50),
            'is_published' => false,
        ]);

        return response()->json(['success' => true, 'data' => $exam], 201);
    }

    public function publish(Request $request, Exam $exam): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ((int) $exam->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $exam->forceFill(['is_published' => true])->save();

        return response()->json(['success' => true, 'data' => $exam->fresh()]);
    }
}
