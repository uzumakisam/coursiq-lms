<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter',
                'code' => 'starter_monthly',
                'billing_interval' => 'monthly',
                'price_minor' => 2900,
                'currency' => 'USD',
                'is_active' => true,
                'limits_json' => ['users' => 50, 'courses' => 20, 'storage_gb' => 20],
            ],
            [
                'name' => 'Growth',
                'code' => 'growth_monthly',
                'billing_interval' => 'monthly',
                'price_minor' => 9900,
                'currency' => 'USD',
                'is_active' => true,
                'limits_json' => ['users' => 500, 'courses' => 200, 'storage_gb' => 250],
            ],
            [
                'name' => 'Enterprise',
                'code' => 'enterprise_yearly',
                'billing_interval' => 'yearly',
                'price_minor' => 199000,
                'currency' => 'USD',
                'is_active' => true,
                'limits_json' => ['users' => 10000, 'courses' => 5000, 'storage_gb' => 2000],
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(
                ['code' => $plan['code']],
                $plan
            );
        }
    }
}
