<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Providers;

use Illuminate\Support\ServiceProvider;

class AccessControlServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Reserved for gates/policies/observers in AccessControl module.
    }
}
