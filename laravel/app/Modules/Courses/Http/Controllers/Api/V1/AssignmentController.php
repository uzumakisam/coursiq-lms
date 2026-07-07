<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Assignment;
use App\Models\Course;
use App\Modules\Courses\Http\Requests\CreateAssignmentRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssignmentController
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $assignments = Assignment::query()
            ->where('tenant_id', $tenantId)
            ->with('course:id,title,slug')
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $assignments]);
    }

    public function store(CreateAssignmentRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $course = Course::query()->findOrFail((int) $request->validated('course_id'));

        if ((int) $course->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $assignment = Assignment::query()->create([
            'tenant_id' => $tenantId,
            'course_id' => $course->id,
            'title' => $request->validated('title'),
            'description' => $request->validated('description'),
            'due_at' => $request->validated('due_at'),
            'max_score' => (int) $request->validated('max_score', 100),
            'allow_late_submission' => (bool) $request->validated('allow_late_submission', false),
            'is_published' => false,
        ]);

        return response()->json(['success' => true, 'data' => $assignment], 201);
    }

    public function publish(Request $request, Assignment $assignment): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ((int) $assignment->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $assignment->forceFill([
            'is_published' => true,
            'published_at' => $assignment->published_at ?? now(),
        ])->save();

        return response()->json(['success' => true, 'data' => $assignment->fresh()]);
    }
}
