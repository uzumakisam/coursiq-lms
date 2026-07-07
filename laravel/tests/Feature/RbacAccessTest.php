<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RbacAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_role_endpoint(): void
    {
        $studentRole = Role::query()->create([
            'tenant_id' => 1,
            'name' => 'Student',
            'slug' => 'student',
            'description' => null,
            'is_system' => true,
        ]);

        $user = User::query()->create([
            'tenant_id' => 1,
            'first_name' => 'Stu',
            'last_name' => 'Dent',
            'email' => 'student@example.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);
        $user->roles()->sync([$studentRole->id]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/roles')->assertForbidden();
    }
}
