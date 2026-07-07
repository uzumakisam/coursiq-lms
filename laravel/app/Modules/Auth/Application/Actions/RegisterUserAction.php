<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Actions;

use App\Models\User;
use App\Modules\Auth\Domain\Events\UserRegistered;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterUserAction
{
    /**
     * @param array<string, mixed> $payload
     */
    public function execute(array $payload): User
    {
        return DB::transaction(function () use ($payload): User {
            $user = User::query()->create([
                'tenant_id' => Arr::get($payload, 'tenant_id'),
                'first_name' => (string) $payload['first_name'],
                'last_name' => (string) $payload['last_name'],
                'email' => (string) $payload['email'],
                'phone' => Arr::get($payload, 'phone'),
                'password' => Hash::make((string) $payload['password']),
                'status' => 'pending',
                'preferred_locale' => 'en',
                'timezone' => 'UTC',
            ]);

            event(new UserRegistered($user));

            return $user;
        });
    }
}
