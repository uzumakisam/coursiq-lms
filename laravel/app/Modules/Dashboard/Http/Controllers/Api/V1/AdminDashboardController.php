<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDashboardController
{
    public function summary(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);

        $totalUsers = User::query()->where('tenant_id', $tenantId)->count();
        $publishedCourses = Course::query()->where('tenant_id', $tenantId)->where('status', 'published')->count();
        $draftCourses = Course::query()->where('tenant_id', $tenantId)->where('status', 'draft')->count();
        $activeEnrollments = Enrollment::query()->where('tenant_id', $tenantId)->where('status', 'active')->count();
        $paidRevenueMinor = (int) Order::query()
            ->where('tenant_id', $tenantId)
            ->where('status', 'paid')
            ->sum('total_minor');

        return response()->json([
            'success' => true,
            'data' => [
                'users_total' => $totalUsers,
                'courses_published' => $publishedCourses,
                'courses_draft' => $draftCourses,
                'enrollments_active' => $activeEnrollments,
                'revenue_paid_minor' => $paidRevenueMinor,
            ],
        ]);
    }
}
