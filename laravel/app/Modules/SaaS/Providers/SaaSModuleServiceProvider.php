<?php

declare(strict_types=1);

namespace App\Modules\SaaS\Providers;

use Illuminate\Support\ServiceProvider;

class SaaSModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Reserved for SaaS observers/listeners.
    }
}
