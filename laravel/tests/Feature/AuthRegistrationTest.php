<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_user_and_profile(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Asha',
            'last_name' => 'Roy',
            'email' => 'asha@example.com',
            'password' => 'StrongPass!123',
            'password_confirmation' => 'StrongPass!123',
            'terms_accepted' => true,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email_verification_required', true);

        $user = User::query()->where('email', 'asha@example.com')->firstOrFail();
        $this->assertDatabaseHas('profiles', ['user_id' => $user->id]);
        $this->assertInstanceOf(Profile::class, $user->profile()->first());
    }
}
