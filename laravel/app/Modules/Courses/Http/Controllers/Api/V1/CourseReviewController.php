<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Modules\Courses\Http\Requests\StoreCourseReviewRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseReviewController
{
    public function store(StoreCourseReviewRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $course = Course::query()->findOrFail((int) $request->validated('course_id'));

        if ((int) $course->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $enrolled = Enrollment::query()
            ->where('tenant_id', $tenantId)
            ->where('course_id', $course->id)
            ->where('student_id', $request->user()->id)
            ->where('status', 'active')
            ->exists();

        if (! $enrolled) {
            return response()->json(['success' => false, 'message' => 'Enrollment required to review this course.'], 403);
        }

        $review = CourseReview::query()->updateOrCreate(
            [
                'course_id' => $course->id,
                'user_id' => $request->user()->id,
            ],
            [
                'tenant_id' => $tenantId,
                'rating' => (int) $request->validated('rating'),
                'comment' => $request->validated('comment'),
                'is_published' => true,
            ]
        );

        return response()->json(['success' => true, 'data' => $review], 201);
    }

    public function index(Request $request, Course $course): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ((int) $course->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $reviews = CourseReview::query()
            ->where('tenant_id', $tenantId)
            ->where('course_id', $course->id)
            ->where('is_published', true)
            ->with('user:id,first_name,last_name')
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $reviews]);
    }
}
