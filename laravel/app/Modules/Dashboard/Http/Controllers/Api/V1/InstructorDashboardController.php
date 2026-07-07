<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InstructorDashboardController
{
    public function summary(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $instructorId = (int) $request->user()->id;

        $courseIds = Course::query()
            ->where('tenant_id', $tenantId)
            ->where('instructor_id', $instructorId)
            ->pluck('id')
            ->all();

        $totalCourses = count($courseIds);
        $publishedCourses = Course::query()
            ->where('tenant_id', $tenantId)
            ->where('instructor_id', $instructorId)
            ->where('status', 'published')
            ->count();

        $studentsTotal = Enrollment::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('course_id', $courseIds)
            ->distinct('student_id')
            ->count('student_id');

        $revenueMinor = (int) Order::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('course_id', $courseIds)
            ->where('status', 'paid')
            ->sum('total_minor');

        return response()->json([
            'success' => true,
            'data' => [
                'courses_total' => $totalCourses,
                'courses_published' => $publishedCourses,
                'students_total' => $studentsTotal,
                'revenue_paid_minor' => $revenueMinor,
            ],
        ]);
    }
}
