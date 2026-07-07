<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InstallerUpdaterFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_installer_setup_creates_lock_and_admin_user(): void
    {
        $this->postJson('/api/v1/install/setup', [
            'db' => [
                'host' => '127.0.0.1',
                'port' => 3306,
                'database' => 'coursiq',
                'username' => 'root',
                'password' => 'secret',
            ],
            'admin' => [
                'first_name' => 'System',
                'last_name' => 'Admin',
                'email' => 'admin@coursiq.test',
                'password' => 'StrongPass!123',
                'password_confirmation' => 'StrongPass!123',
            ],
            'mail' => [
                'from_address' => 'no-reply@coursiq.test',
                'host' => 'smtp.mail.test',
                'port' => 1025,
            ],
            'storage' => ['driver' => 'local'],
            'install_demo' => false,
            'app_version' => '1.0.0',
            'build_channel' => 'stable',
        ])->assertCreated()->assertJsonPath('data.installed', true);

        $this->getJson('/api/v1/install/status')
            ->assertOk()
            ->assertJsonPath('data.installed', true);

        $this->assertDatabaseHas('install_locks', ['key' => 'installed']);
        $this->assertDatabaseHas('users', ['email' => 'admin@coursiq.test']);
        $this->assertDatabaseHas('system_meta', ['key' => 'installed_version', 'value' => '1.0.0']);
    }

    public function test_admin_updater_records_update_history(): void
    {
        $permission = Permission::query()->create([
            'module' => 'roles',
            'action' => 'manage',
            'code' => 'roles.manage',
            'description' => null,
        ]);

        $role = Role::query()->create([
            'tenant_id' => null,
            'name' => 'Admin',
            'slug' => 'admin',
            'description' => null,
            'is_system' => true,
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::query()->create([
            'tenant_id' => null,
            'first_name' => 'Ad',
            'last_name' => 'Min',
            'email' => 'ops@coursiq.test',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);
        $user->roles()->sync([$role->id]);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/admin/updater/apply', [
            'package_version' => '1.0.1',
            'package_checksum' => 'sha256:test',
            'backup_taken' => true,
            'notes' => ['channel' => 'stable'],
        ])->assertCreated()->assertJsonPath('data.package_version', '1.0.1');

        $this->assertDatabaseHas('update_history', [
            'package_version' => '1.0.1',
            'status' => 'succeeded',
            'backup_taken' => true,
        ]);
    }
}
