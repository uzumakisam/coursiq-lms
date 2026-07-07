<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaasOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_saas_onboarding_creates_tenant_owner_subscription_and_domain(): void
    {
        Plan::query()->create([
            'name' => 'Starter',
            'code' => 'starter_monthly',
            'billing_interval' => 'monthly',
            'price_minor' => 2900,
            'currency' => 'USD',
            'is_active' => true,
            'limits_json' => ['users' => 50],
        ]);

        $response = $this->postJson('/api/v1/saas/onboard', [
            'tenant_name' => 'Acme Academy',
            'tenant_slug' => 'acme-academy',
            'first_name' => 'Asha',
            'last_name' => 'Roy',
            'email' => 'asha@acme.com',
            'password' => 'StrongPass!123',
            'password_confirmation' => 'StrongPass!123',
            'plan_code' => 'starter_monthly',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tenant.slug', 'acme-academy')
            ->assertJsonPath('data.subscription.plan_code', 'starter_monthly');

        $this->assertDatabaseHas('tenants', ['slug' => 'acme-academy']);
        $this->assertDatabaseHas('users', ['email' => 'asha@acme.com']);
        $this->assertDatabaseHas('subscriptions', ['status' => 'trialing']);
        $this->assertDatabaseHas('tenant_domains', ['host' => 'acme-academy.coursiq.local']);
    }
}
