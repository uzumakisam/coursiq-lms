<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['module' => 'users', 'action' => 'view', 'code' => 'users.view'],
            ['module' => 'users', 'action' => 'create', 'code' => 'users.create'],
            ['module' => 'users', 'action' => 'update', 'code' => 'users.update'],
            ['module' => 'roles', 'action' => 'manage', 'code' => 'roles.manage'],
            ['module' => 'courses', 'action' => 'publish', 'code' => 'courses.publish'],
            ['module' => 'quiz', 'action' => 'manage', 'code' => 'quiz.manage'],
            ['module' => 'assignment', 'action' => 'manage', 'code' => 'assignment.manage'],
            ['module' => 'payments', 'action' => 'manage', 'code' => 'payments.manage'],
            ['module' => 'cms', 'action' => 'manage', 'code' => 'cms.manage'],
            ['module' => 'payouts', 'action' => 'approve', 'code' => 'payouts.approve'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(['code' => $permission['code']], $permission);
        }

        $roles = [
            ['name' => 'Super Admin', 'slug' => 'super_admin', 'is_system' => true],
            ['name' => 'Admin', 'slug' => 'admin', 'is_system' => true],
            ['name' => 'Instructor', 'slug' => 'instructor', 'is_system' => true],
            ['name' => 'Student', 'slug' => 'student', 'is_system' => true],
        ];

        foreach ($roles as $roleData) {
            $role = Role::query()->updateOrCreate(
                ['tenant_id' => null, 'slug' => $roleData['slug']],
                [
                    'name' => $roleData['name'],
                    'description' => null,
                    'is_system' => $roleData['is_system'],
                ]
            );

            if ($roleData['slug'] === 'super_admin') {
                $role->permissions()->sync(Permission::query()->pluck('id')->all());
            }
            if ($roleData['slug'] === 'admin') {
                $role->permissions()->sync(Permission::query()->whereNotIn('code', ['payouts.approve'])->pluck('id')->all());
            }
            if ($roleData['slug'] === 'instructor') {
                $role->permissions()->sync(Permission::query()->whereIn('code', ['courses.publish', 'quiz.manage', 'assignment.manage', 'cms.manage'])->pluck('id')->all());
            }
            if ($roleData['slug'] === 'student') {
                $role->permissions()->sync([]);
            }
        }
    }
}
