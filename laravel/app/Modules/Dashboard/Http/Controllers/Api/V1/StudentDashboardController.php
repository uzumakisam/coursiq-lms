<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers\Api\V1;

use App\Models\Enrollment;
use App\Models\Exam;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentDashboardController
{
    public function summary(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $studentId = (int) $request->user()->id;

        $enrollments = Enrollment::query()
            ->where('tenant_id', $tenantId)
            ->where('student_id', $studentId)
            ->get(['course_id', 'progress_percent', 'completed_at']);

        $courseIds = $enrollments->pluck('course_id')->all();
        $completedCourses = $enrollments->filter(function (Enrollment $enrollment): bool {
            return (int) $enrollment->progress_percent >= 100 || $enrollment->completed_at !== null;
        })->count();

        $availableExams = Exam::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('course_id', $courseIds)
            ->where('is_published', true)
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'enrollments_total' => count($courseIds),
                'courses_completed' => $completedCourses,
                'available_exams' => $availableExams,
            ],
        ]);
    }
}
