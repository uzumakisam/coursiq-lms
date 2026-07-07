<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_instructor_and_student_dashboard_summaries_return_expected_counts(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Acme Academy',
            'slug' => 'acme-academy',
            'status' => 'active',
            'owner_user_id' => null,
            'billing_email' => 'billing@acme.com',
            'default_locale' => 'en',
            'default_timezone' => 'UTC',
        ]);

        $rolesManage = Permission::query()->create([
            'module' => 'roles',
            'action' => 'manage',
            'code' => 'roles.manage',
            'description' => null,
        ]);

        $adminRole = Role::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Admin',
            'slug' => 'admin',
            'description' => null,
            'is_system' => true,
        ]);
        $adminRole->permissions()->sync([$rolesManage->id]);

        $admin = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Ad',
            'last_name' => 'Min',
            'email' => 'admin@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);
        $admin->roles()->sync([$adminRole->id]);

        $instructor = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Ina',
            'last_name' => 'Structor',
            'email' => 'instructor@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);

        $student = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Stu',
            'last_name' => 'Dent',
            'email' => 'student@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);

        $course = Course::query()->create([
            'tenant_id' => $tenant->id,
            'instructor_id' => $instructor->id,
            'title' => 'Laravel Mastery',
            'slug' => 'laravel-mastery',
            'description' => null,
            'status' => 'published',
            'price_minor' => 5000,
            'currency' => 'USD',
            'published_at' => now(),
        ]);

        Enrollment::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'active',
            'enrolled_at' => now(),
            'progress_percent' => 100,
            'completed_at' => now(),
        ]);

        Exam::query()->create([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'title' => 'Final Exam',
            'description' => null,
            'duration_minutes' => 30,
            'max_attempts' => 1,
            'pass_mark' => 50,
            'is_published' => true,
        ]);

        Order::query()->create([
            'tenant_id' => $tenant->id,
            'student_id' => $student->id,
            'course_id' => $course->id,
            'coupon_id' => null,
            'order_no' => 'ORD-DASH12345',
            'status' => 'paid',
            'subtotal_minor' => 5000,
            'discount_minor' => 0,
            'total_minor' => 5000,
            'currency' => 'USD',
            'placed_at' => now(),
        ]);

        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/admin/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.revenue_paid_minor', 5000)
            ->assertJsonPath('data.courses_published', 1);

        Sanctum::actingAs($instructor);
        $this->getJson('/api/v1/instructor/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.courses_total', 1)
            ->assertJsonPath('data.students_total', 1);

        Sanctum::actingAs($student);
        $this->getJson('/api/v1/student/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.enrollments_total', 1)
            ->assertJsonPath('data.courses_completed', 1)
            ->assertJsonPath('data.available_exams', 1);
    }
}
