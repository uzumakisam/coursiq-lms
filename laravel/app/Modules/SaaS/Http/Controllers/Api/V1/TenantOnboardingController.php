<?php

declare(strict_types=1);

namespace App\Modules\SaaS\Http\Controllers\Api\V1;

use App\Models\Plan;
use App\Models\Role;
use App\Modules\SaaS\Application\Actions\CreateTenantWithOwnerAction;
use App\Modules\SaaS\Application\Actions\SubscribeTenantToPlanAction;
use App\Modules\SaaS\Http\Requests\TenantOnboardingRequest;
use Illuminate\Http\JsonResponse;

class TenantOnboardingController
{
    public function __construct(
        private readonly CreateTenantWithOwnerAction $createTenantWithOwnerAction,
        private readonly SubscribeTenantToPlanAction $subscribeTenantToPlanAction,
    ) {
    }

    public function onboard(TenantOnboardingRequest $request): JsonResponse
    {
        $tenant = $this->createTenantWithOwnerAction->execute($request->validated());

        $plan = Plan::query()->where('code', $request->validated('plan_code'))->firstOrFail();
        $subscription = $this->subscribeTenantToPlanAction->execute($tenant, $plan);

        $adminRole = Role::query()
            ->where(function ($query) use ($tenant): void {
                $query->where('tenant_id', $tenant->id)->where('slug', 'admin')
                    ->orWhere(function ($query): void {
                        $query->whereNull('tenant_id')->where('slug', 'admin');
                    });
            })
            ->first();

        if ($adminRole) {
            $tenant->owner?->roles()->syncWithoutDetaching([$adminRole->id]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tenant onboarded successfully',
            'data' => [
                'tenant' => [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'slug' => $tenant->slug,
                    'status' => $tenant->status,
                    'primary_domain' => $tenant->domains->firstWhere('is_primary', true)?->host,
                ],
                'owner' => [
                    'id' => $tenant->owner?->id,
                    'email' => $tenant->owner?->email,
                ],
                'subscription' => [
                    'id' => $subscription->id,
                    'status' => $subscription->status,
                    'plan_code' => $plan->code,
                    'renews_at' => $subscription->renews_at,
                ],
            ],
        ], 201);
    }
}
