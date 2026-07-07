<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_paid_order_creates_enrollment(): void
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

        Sanctum::actingAs($student);

        $order = $this->postJson('/api/v1/payments/orders', [
            'course_id' => $course->id,
        ])->assertCreated();

        $orderId = (int) $order->json('data.id');

        $this->postJson("/api/v1/payments/orders/{$orderId}/capture", [
            'provider' => 'manual_test',
            'provider_payment_id' => 'pay_123',
            'meta' => ['note' => 'test'],
        ])->assertOk()->assertJsonPath('data.status', 'paid');

        $this->assertDatabaseHas('enrollments', [
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'active',
        ]);
    }

    public function test_coupon_creation_requires_payments_manage_permission(): void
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

        $permission = Permission::query()->create([
            'module' => 'payments',
            'action' => 'manage',
            'code' => 'payments.manage',
            'description' => null,
        ]);

        $role = Role::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Finance',
            'slug' => 'finance',
            'description' => null,
            'is_system' => false,
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Fin',
            'last_name' => 'Ops',
            'email' => 'finance@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);
        $user->roles()->sync([$role->id]);

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/payments/coupons', [
            'code' => 'SAVE10',
            'discount_type' => 'percent',
            'discount_value' => 10,
        ])->assertCreated();
    }
}
