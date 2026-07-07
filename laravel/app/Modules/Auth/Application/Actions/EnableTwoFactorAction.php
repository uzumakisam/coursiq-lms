<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Actions;

use App\Models\User;
use App\Models\UserSecuritySetting;

class EnableTwoFactorAction
{
    /**
     * @return array{secret: string, qr_payload: string}
     */
    public function execute(User $user): array
    {
        $secret = bin2hex(random_bytes(10));
        $qrPayload = sprintf('otpauth://totp/Coursiq:%s?secret=%s&issuer=Coursiq', $user->email, $secret);

        UserSecuritySetting::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'two_factor_secret_encrypted' => encrypt($secret),
                'two_factor_enabled' => false,
            ]
        );

        return [
            'secret' => $secret,
            'qr_payload' => $qrPayload,
        ];
    }
}
