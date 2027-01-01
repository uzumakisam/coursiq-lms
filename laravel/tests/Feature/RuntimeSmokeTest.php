<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuntimeSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_route_boots_the_application(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_api_rejects_non_local_environments(): void
    {
        $this->app->instance('env', 'production');

        $this->getJson('/api/v1/install/status')
            ->assertStatus(503)
            ->assertJsonPath('success', false);
    }

    public function test_api_rejects_non_loopback_requests(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.12'])
            ->getJson('/api/v1/install/status')
            ->assertStatus(503);
    }

    public function test_real_sanctum_token_can_read_authenticated_profile(): void
    {
        User::query()->create([
            'first_name' => 'Demo',
            'last_name' => 'Learner',
            'email' => 'learner@example.test',
            'password' => 'LocalFixturePassword!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);

        $this->getJson('/api/v1/me')->assertUnauthorized();

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'learner@example.test',
            'password' => 'LocalFixturePassword!123',
        ])->assertOk();

        $token = $login->json('data.access_token');
        $this->assertIsString($token);
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'learner@example.test');
    }
}
