<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Application\Actions;

use App\Models\User;

class AssignRoleToUserAction
{
    /**
     * @param array<int, int> $roleIds
     */
    public function execute(User $user, array $roleIds): void
    {
        $user->roles()->sync($roleIds);
    }
}
