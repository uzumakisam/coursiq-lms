<?php

declare(strict_types=1);

namespace App\Modules\SaaS\Application\Actions;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Carbon\CarbonImmutable;

class SubscribeTenantToPlanAction
{
    public function execute(Tenant $tenant, Plan $plan): Subscription
    {
        $now = CarbonImmutable::now();
        $renewsAt = $plan->billing_interval === 'yearly' ? $now->addYear() : $now->addMonth();

        return Subscription::query()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'trialing',
            'started_at' => $now,
            'renews_at' => $renewsAt,
            'ends_at' => null,
            'provider' => null,
            'provider_subscription_id' => null,
        ]);
    }
}
