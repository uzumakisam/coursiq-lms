<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\Enrollment;
use App\Modules\Courses\Http\Requests\EnrollCourseRequest;
use App\Modules\Courses\Support\CourseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnrollmentController
{
    public function myEnrollments(Request $request): JsonResponse
    {
        $tenantId = CourseAccess::tenantId($request);

        $items = Enrollment::query()
            ->where('tenant_id', $tenantId)
            ->where('student_id', $request->user()->id)
            ->with('course:id,title,slug,status')
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function enroll(EnrollCourseRequest $request): JsonResponse
    {
        $tenantId = CourseAccess::tenantId($request);
        $course = Course::query()->findOrFail((int) $request->validated('course_id'));

        if ((int) $course->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant enrollment is forbidden.');
        }

        if ($course->status !== 'published') {
            return response()->json(['success' => false, 'message' => 'Course is not published.'], 422);
        }

        // A direct enrollment must never bypass payment or reactivate a revoked enrollment.
        if ((int) $course->price_minor !== 0) {
            return response()->json(['success' => false, 'message' => 'Paid enrollment is not available through this endpoint.'], 422);
        }

        $enrollment = Enrollment::query()->firstOrCreate(
            [
                'course_id' => $course->id,
                'student_id' => $request->user()->id,
            ],
            [
                'tenant_id' => $tenantId,
                'status' => 'active',
                'enrolled_at' => now(),
            ]
        );

        abort_if((int) $enrollment->tenant_id !== $tenantId || $enrollment->status === 'canceled', 403, 'This enrollment is not available.');

        return response()->json(['success' => true, 'data' => $enrollment->fresh()], $enrollment->wasRecentlyCreated ? 201 : 200);
    }
}
