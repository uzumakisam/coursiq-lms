<?php

declare(strict_types=1);

namespace App\Http;

use App\Modules\Auth\Http\Middleware\EnsureTwoFactorPassed;
use App\Modules\Auth\Http\Middleware\EnsureUserIsActive;
use App\Modules\Auth\Http\Middleware\TenantContextMiddleware;
use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * @var array<string, class-string>
     */
    protected $middlewareAliases = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'auth.session' => \Illuminate\Session\Middleware\AuthenticateSession::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'signed' => \App\Http\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'ensure.user.active' => EnsureUserIsActive::class,
        'ensure.2fa.passed' => EnsureTwoFactorPassed::class,
        'tenant.context' => TenantContextMiddleware::class,
    ];
}
