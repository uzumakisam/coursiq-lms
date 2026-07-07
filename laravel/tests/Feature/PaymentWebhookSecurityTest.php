<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentWebhookSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_webhook_marks_order_paid_and_enrolls_student(): void
    {
        putenv('PAYMENT_WEBHOOK_SECRET=test-webhook-secret');
        $_ENV['PAYMENT_WEBHOOK_SECRET'] = 'test-webhook-secret';

        [$tenant, $student, $course, $order] = $this->seedOrderFixture();

        $payload = [
            'event' => 'payment.succeeded',
            'data' => [
                'order_no' => $order->order_no,
                'provider_payment_id' => 'txn_12345',
                'amount_minor' => 5000,
                'currency' => 'USD',
            ],
        ];

        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $body, 'test-webhook-secret');

        $this->withHeader('x-webhook-signature', $signature)
            ->postJson('/api/v1/payments/webhooks/stripe', $payload)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'paid']);
        $this->assertDatabaseHas('payments', ['provider' => 'stripe', 'provider_payment_id' => 'txn_12345', 'status' => 'succeeded']);
        $this->assertDatabaseHas('enrollments', [
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'active',
        ]);
    }

    public function test_invalid_signature_is_rejected_and_order_not_paid(): void
    {
        putenv('PAYMENT_WEBHOOK_SECRET=test-webhook-secret');
        $_ENV['PAYMENT_WEBHOOK_SECRET'] = 'test-webhook-secret';

        [, , , $order] = $this->seedOrderFixture();

        $payload = [
            'event' => 'payment.succeeded',
            'data' => [
                'order_no' => $order->order_no,
                'provider_payment_id' => 'txn_bad',
                'amount_minor' => 5000,
                'currency' => 'USD',
            ],
        ];

        $this->withHeader('x-webhook-signature', 'bad-signature')
            ->postJson('/api/v1/payments/webhooks/stripe', $payload)
            ->assertUnauthorized();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
        $this->assertDatabaseMissing('payments', ['provider_payment_id' => 'txn_bad']);
    }

    /**
     * @return array{0: Tenant, 1: User, 2: Course, 3: Order}
     */
    private function seedOrderFixture(): array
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

        $order = Order::query()->create([
            'tenant_id' => $tenant->id,
            'student_id' => $student->id,
            'course_id' => $course->id,
            'coupon_id' => null,
            'order_no' => 'ORD-SECURE12345',
            'status' => 'pending',
            'subtotal_minor' => 5000,
            'discount_minor' => 0,
            'total_minor' => 5000,
            'currency' => 'USD',
            'placed_at' => now(),
        ]);

        return [$tenant, $student, $course, $order];
    }
}
