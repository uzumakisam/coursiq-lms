<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Actions;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\{Hash, Cache, Mail, RateLimiter};

class LoginUserAction
{
    /**
     * @param array<string, mixed> $payload
     * @return array{token: ?string, user: User}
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

        if (app()->environment('production')) {
            if ($user->status !== 'active' || $user->tenant?->status !== 'active' || $user->securitySetting?->two_factor_enabled) {
                throw new AuthenticationException('Account unavailable.');
            }
            abort_unless(config('mail.default') === 'smtp', 503, 'Mail delivery must be configured.');
            $key = 'academy-login:'.$user->id;
            if (empty($payload['code'])) {
                abort_unless(RateLimiter::attempt($key.':send', 3, function () use ($key, $user) {
                    $code = (string) random_int(10000000, 99999999);
                    Cache::put($key, Hash::make($code), 300);
                    Mail::raw("Your Coursiq sign-in code is ".$code.". It expires in 5 minutes.",
                        fn ($message) => $message->to($user->email)->subject('Coursiq sign-in code'));
                }, 900), 429, 'Please wait before requesting another code.');
                return ['token' => null, 'user' => $user];
            }
            Cache::lock($key.':check', 10)->block(3, function () use ($key, $payload) {
                $hash = Cache::get($key);
                if (!$hash || RateLimiter::tooManyAttempts($key.':verify', 5) || !Hash::check($payload['code'], $hash)) {
                    RateLimiter::hit($key.':verify', 300);
                    throw new AuthenticationException('Invalid or expired code.');
                }
                Cache::forget($key);
                RateLimiter::clear($key.':verify');
            });
            if (!$user->email_verified_at) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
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
            'token' => $user->createToken(app()->environment('production') ? 'verified-academy' : 'api', ['*'], now()->addHour())->plainTextToken,
            'user' => $user,
        ];
    }
}
