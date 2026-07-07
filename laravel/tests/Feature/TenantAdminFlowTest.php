<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenantAdminFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_admin_can_manage_users_and_settings(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Acme Academy',
            'slug' => 'acme-academy',
            'status' => 'active',
            'owner_user_id' => null,
            'billing_email' => 'billing@acme.com',
            'default_locale' => 'en',
            'default_timezone' => 'UTC',
            'settings_json' => [],
        ]);

        $permission = Permission::query()->create([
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
        $adminRole->permissions()->sync([$permission->id]);

        $manager = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Tenant',
            'last_name' => 'Admin',
            'email' => 'admin@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);
        $manager->roles()->sync([$adminRole->id]);

        Sanctum::actingAs($manager);

        $created = $this->postJson('/api/v1/tenant/users', [
            'first_name' => 'New',
            'last_name' => 'Instructor',
            'email' => 'instructor@acme.com',
            'password' => 'StrongPass!123',
            'password_confirmation' => 'StrongPass!123',
            'status' => 'active',
            'roles' => ['admin'],
        ])->assertCreated()->assertJsonPath('data.email', 'instructor@acme.com');

        $userId = (int) $created->json('data.id');

        $this->patchJson("/api/v1/tenant/users/{$userId}/status", [
            'status' => 'suspended',
        ])->assertOk()->assertJsonPath('data.status', 'suspended');

        $this->getJson('/api/v1/tenant/users')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->putJson('/api/v1/tenant/settings', [
            'name' => 'Acme Academy Pro',
            'billing_email' => 'ops@acme.com',
            'branding' => [
                'logo_url' => 'https://cdn.example.com/logo.png',
                'primary_color' => '#0A84FF',
            ],
            'settings' => [
                'allow_self_signup' => false,
            ],
        ])->assertOk()->assertJsonPath('data.name', 'Acme Academy Pro');

        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'tenant_id' => $tenant->id,
            'status' => 'suspended',
        ]);

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'name' => 'Acme Academy Pro',
            'billing_email' => 'ops@acme.com',
        ]);
    }
}
