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

class RbacAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_role_endpoint(): void
    {
        $tenant = $this->createTenant('student');
        $studentRole = Role::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Student',
            'slug' => 'student',
            'description' => null,
            'is_system' => true,
        ]);

        $user = User::query()->create([
            'tenant_id' => $tenant->id,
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

    public function test_admin_cannot_assign_roles_across_tenants(): void
    {
        $tenant = $this->createTenant('admin');
        $otherTenant = $this->createTenant('other');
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

        $assignRole = Role::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Instructor',
            'slug' => 'instructor',
            'description' => null,
            'is_system' => true,
        ]);

        $admin = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Ad',
            'last_name' => 'Min',
            'email' => 'admin@example.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);
        $admin->roles()->sync([$adminRole->id]);

        $otherTenantUser = User::query()->create([
            'tenant_id' => $otherTenant->id,
            'first_name' => 'Other',
            'last_name' => 'Tenant',
            'email' => 'other@example.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);

        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/admin/users/{$otherTenantUser->id}/roles", [
            'roles' => ['instructor'],
        ])->assertForbidden();

        $this->assertCount(0, $otherTenantUser->roles()->get());
    }

    private function createTenant(string $slug): Tenant
    {
        return Tenant::query()->create([
            'name' => ucfirst($slug).' tenant',
            'slug' => $slug,
            'billing_email' => $slug.'@example.com',
            'status' => 'active',
        ]);
    }
}
