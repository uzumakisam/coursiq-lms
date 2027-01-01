<?php

declare(strict_types=1);

return [
    App\Providers\AuthServiceProvider::class,
    App\Modules\Auth\Providers\AuthModuleServiceProvider::class,
    App\Modules\AccessControl\Providers\AccessControlServiceProvider::class,
    App\Modules\SaaS\Providers\SaaSModuleServiceProvider::class,
];
