<?php

declare(strict_types=1);

namespace App\Modules\SaaS\Http\Controllers\Api\V1;

use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Modules\SaaS\Http\Requests\AttachDomainRequest;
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
}
