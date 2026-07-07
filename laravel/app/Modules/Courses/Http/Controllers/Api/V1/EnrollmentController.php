<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\Enrollment;
use App\Modules\Courses\Http\Requests\EnrollCourseRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnrollmentController
{
    public function myEnrollments(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);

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
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $course = Course::query()->findOrFail((int) $request->validated('course_id'));

        if ((int) $course->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant enrollment is forbidden.');
        }

        if ($course->status !== 'published') {
            return response()->json(['success' => false, 'message' => 'Course is not published.'], 422);
        }

        $enrollment = Enrollment::query()->updateOrCreate(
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

        return response()->json(['success' => true, 'data' => $enrollment], 201);
    }
}
