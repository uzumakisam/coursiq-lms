<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Actions;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;

class LoginUserAction
{
    /**
     * @param array<string, mixed> $payload
     * @return array{token: string, user: User}
     */
    public function execute(array $payload, string $ipAddress): array
    {
        /** @var User|null $user */
        $user = User::query()->where('email', (string) $payload['email'])->first();

        if (! $user || ! Hash::check((string) $payload['password'], $user->password)) {
            LoginAttempt::query()->create([
                'email' => (string) $payload['email'],
                'ip_address' => $ipAddress,
                'fingerprint' => null,
                'status' => 'failed',
                'reason' => 'invalid_credentials',
                'attempted_at' => now(),
            ]);

            throw new AuthenticationException('Invalid credentials.');
        }

        if ($user->status === 'suspended') {
            LoginAttempt::query()->create([
                'email' => $user->email,
                'ip_address' => $ipAddress,
                'fingerprint' => null,
                'status' => 'locked',
                'reason' => 'account_suspended',
                'attempted_at' => now(),
            ]);

            throw new AuthenticationException('Account suspended.');
        }

        $user->forceFill(['last_login_at' => now()])->save();

        LoginAttempt::query()->create([
            'email' => $user->email,
            'ip_address' => $ipAddress,
            'fingerprint' => null,
            'status' => 'success',
            'reason' => null,
            'attempted_at' => now(),
        ]);

        return [
            'token' => $user->createToken('api', ['*'], now()->addHour())->plainTextToken,
            'user' => $user,
        ];
    }
}
