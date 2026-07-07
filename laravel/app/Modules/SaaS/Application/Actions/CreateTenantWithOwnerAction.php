<?php

declare(strict_types=1);

namespace App\Modules\SaaS\Application\Actions;

use App\Models\Profile;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateTenantWithOwnerAction
{
    /**
     * @param array<string, mixed> $payload
     */
    public function execute(array $payload): Tenant
    {
        return DB::transaction(function () use ($payload): Tenant {
            $tenant = Tenant::query()->create([
                'name' => (string) $payload['tenant_name'],
                'slug' => (string) $payload['tenant_slug'],
                'status' => 'trial',
                'billing_email' => (string) $payload['email'],
                'default_locale' => 'en',
                'default_timezone' => 'UTC',
                'settings_json' => [
                    'branding' => [],
                    'features' => [
                        'courses' => true,
                        'exams' => true,
                    ],
                ],
            ]);

            $owner = User::query()->create([
                'tenant_id' => $tenant->id,
                'first_name' => (string) $payload['first_name'],
                'last_name' => (string) $payload['last_name'],
                'email' => (string) $payload['email'],
                'password' => Hash::make((string) $payload['password']),
                'status' => 'active',
                'preferred_locale' => 'en',
                'timezone' => 'UTC',
            ]);

            Profile::query()->create([
                'user_id' => $owner->id,
                'tenant_id' => $tenant->id,
                'display_name' => trim($owner->first_name . ' ' . $owner->last_name),
                'preferences_json' => [
                    'locale' => 'en',
                    'timezone' => 'UTC',
                ],
            ]);

            $tenant->forceFill(['owner_user_id' => $owner->id])->save();

            TenantDomain::query()->create([
                'tenant_id' => $tenant->id,
                'host' => sprintf('%s.coursiq.local', $tenant->slug),
                'is_primary' => true,
                'is_verified' => false,
                'verification_token' => Str::random(32),
            ]);

            return $tenant->fresh(['owner', 'domains']);
        });
    }
}
