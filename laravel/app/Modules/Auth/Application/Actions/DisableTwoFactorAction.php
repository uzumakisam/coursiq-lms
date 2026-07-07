<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Actions;

use App\Models\User;
use App\Models\UserSecuritySetting;

class DisableTwoFactorAction
{
    public function execute(User $user): void
    {
        UserSecuritySetting::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'two_factor_enabled' => false,
                'two_factor_secret_encrypted' => null,
                'two_factor_recovery_codes_encrypted' => null,
            ]
        );
    }
}
