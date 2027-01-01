<?php

declare(strict_types=1);

namespace App\Modules\SaaS\Http\Controllers\Api\V1;

use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Modules\SaaS\Http\Requests\AttachDomainRequest;
use App\Modules\SaaS\Http\Requests\CreateTenantUserRequest;
use App\Modules\SaaS\Http\Requests\UpdateTenantSettingsRequest;
use App\Modules\SaaS\Http\Requests\UpdateTenantUserStatusRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TenantAdminController
{
    public function showCurrent(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $tenant = Tenant::query()
            ->with(['domains', 'subscriptions.plan'])
            ->findOrFail($tenantId);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'status' => $tenant->status,
                'billing_email' => $tenant->billing_email,
                'domains' => $tenant->domains,
                'active_subscription' => $tenant->subscriptions->sortByDesc('id')->first(),
            ],
        ]);
    }

    public function attachDomain(AttachDomainRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $tenant = Tenant::query()->findOrFail($tenantId);

        if ($request->boolean('is_primary')) {
            TenantDomain::query()->where('tenant_id', $tenant->id)->update(['is_primary' => false]);
        }

        $domain = TenantDomain::query()->create([
            'tenant_id' => $tenant->id,
            'host' => Str::lower($request->validated('host')),
            'is_primary' => $request->boolean('is_primary'),
            'is_verified' => false,
            'verification_token' => Str::random(32),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Domain attached successfully',
            'data' => [
                'id' => $domain->id,
                'host' => $domain->host,
                'is_primary' => $domain->is_primary,
                'is_verified' => $domain->is_verified,
                'verification_token' => $domain->verification_token,
            ],
        ], 201);
    }

    public function users(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);

        $items = User::query()
            ->where('tenant_id', $tenantId)
            ->with('roles:id,name,slug')
            ->select(['id', 'tenant_id', 'first_name', 'last_name', 'email', 'phone', 'status', 'preferred_locale', 'timezone', 'created_at'])
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function createUser(CreateTenantUserRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);

        $user = User::query()->create([
            'tenant_id' => $tenantId,
            'first_name' => $request->validated('first_name'),
            'last_name' => $request->validated('last_name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'phone' => $request->validated('phone'),
            'status' => $request->validated('status', 'active'),
            'preferred_locale' => $request->validated('preferred_locale', 'en'),
            'timezone' => $request->validated('timezone', 'UTC'),
        ]);

        $roleSlugs = $request->validated('roles', []);
        if (is_array($roleSlugs) && $roleSlugs !== []) {
            $roleIds = \App\Models\Role::query()
                ->where(function ($query) use ($tenantId): void {
                    $query->where('tenant_id', $tenantId)
                        ->orWhereNull('tenant_id');
                })
                ->whereIn('slug', $roleSlugs)
                ->pluck('id')
                ->all();

            if ($roleIds !== []) {
                $user->roles()->syncWithoutDetaching($roleIds);
            }
        }

        return response()->json(['success' => true, 'data' => $user->load('roles:id,name,slug')], 201);
    }

    public function updateUserStatus(UpdateTenantUserStatusRequest $request, User $user): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ((int) $user->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        abort_if($request->user()->is($user), 403, 'You cannot change your own access.');
        if ($request->validated('status') === 'suspended') {
            $user->tokens()->delete();
        }
        $user->forceFill([
            'status' => $request->validated('status'),
        ])->save();

        return response()->json(['success' => true, 'data' => $user->fresh()]);
    }

    public function updateSettings(UpdateTenantSettingsRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $tenant = Tenant::query()->findOrFail($tenantId);

        $settings = $tenant->settings_json ?? [];
        if (! is_array($settings)) {
            $settings = [];
        }

        $branding = $request->validated('branding', null);
        if (is_array($branding)) {
            $settings['branding'] = array_merge(
                is_array($settings['branding'] ?? null) ? $settings['branding'] : [],
                $branding
            );
        }

        $extraSettings = $request->validated('settings', null);
        if (is_array($extraSettings)) {
            $settings = array_merge($settings, $extraSettings);
        }

        $tenant->fill([
            'name' => $request->validated('name', $tenant->name),
            'billing_email' => $request->validated('billing_email', $tenant->billing_email),
            'default_locale' => $request->validated('default_locale', $tenant->default_locale),
            'default_timezone' => $request->validated('default_timezone', $tenant->default_timezone),
            'settings_json' => $settings,
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Tenant settings updated successfully',
            'data' => $tenant->fresh(),
        ]);
    }
}
