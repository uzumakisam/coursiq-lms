<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('roles.manage');
    }

    public function update(User $user, Role $role): bool
    {
        if ($role->is_system && ! $user->roles()->where('slug', 'super_admin')->exists()) {
            return false;
        }

        return $this->sameTenantOrGlobal($user, $role) && $user->hasPermission('roles.manage');
    }

    public function delete(User $user, Role $role): bool
    {
        if ($role->is_system && ! $user->roles()->where('slug', 'super_admin')->exists()) {
            return false;
        }

        return $this->sameTenantOrGlobal($user, $role) && $user->hasPermission('roles.manage');
    }

    private function sameTenantOrGlobal(User $user, Role $role): bool
    {
        return $role->tenant_id === null || (int) $role->tenant_id === (int) $user->tenant_id;
    }
}
