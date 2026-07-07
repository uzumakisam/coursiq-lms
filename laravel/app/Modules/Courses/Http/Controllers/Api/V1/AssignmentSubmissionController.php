<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use App\Modules\Courses\Http\Requests\SubmitAssignmentRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssignmentSubmissionController
{
    public function submit(SubmitAssignmentRequest $request, Assignment $assignment): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ((int) $assignment->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        if (! $assignment->is_published) {
            return response()->json(['success' => false, 'message' => 'Assignment is not published.'], 422);
        }

        $studentId = (int) $request->user()->id;

        $enrolled = Enrollment::query()
            ->where('tenant_id', $tenantId)
            ->where('course_id', $assignment->course_id)
            ->where('student_id', $studentId)
            ->where('status', 'active')
            ->exists();

        if (! $enrolled) {
            return response()->json(['success' => false, 'message' => 'Enrollment required.'], 403);
        }

        $isLate = $assignment->due_at !== null && now()->greaterThan($assignment->due_at);
        if ($isLate && ! $assignment->allow_late_submission) {
            return response()->json(['success' => false, 'message' => 'Assignment due date has passed.'], 422);
        }

        $submission = AssignmentSubmission::query()->updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $studentId,
            ],
            [
                'tenant_id' => $tenantId,
                'submission_text' => $request->validated('submission_text'),
                'submission_files_json' => $request->validated('submission_files', []),
                'status' => 'submitted',
                'submitted_at' => now(),
            ]
        );

        return response()->json(['success' => true, 'data' => $submission], 201);
    }
}
