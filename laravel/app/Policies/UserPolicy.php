<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function view(User $user, User $target): bool
    {
        if ((int) $user->id === (int) $target->id) {
            return true;
        }

        return (int) $user->tenant_id === (int) $target->tenant_id && $user->hasPermission('users.view');
    }

    public function update(User $user, User $target): bool
    {
        if ((int) $user->id === (int) $target->id) {
            return true;
        }

        return (int) $user->tenant_id === (int) $target->tenant_id && $user->hasPermission('users.update');
    }
}
