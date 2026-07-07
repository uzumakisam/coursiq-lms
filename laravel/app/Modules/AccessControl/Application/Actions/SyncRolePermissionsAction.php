<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Application\Actions;

use App\Models\Role;

class SyncRolePermissionsAction
{
    /**
     * @param array<int, int> $permissionIds
     */
    public function execute(Role $role, array $permissionIds): void
    {
        $role->permissions()->sync($permissionIds);
    }
}
