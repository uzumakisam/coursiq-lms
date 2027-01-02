<?php

declare(strict_types=1);

use App\Modules\Auth\Http\Middleware\EnsureTwoFactorPassed;
use App\Modules\Auth\Http\Middleware\EnsureUserIsActive;
use App\Modules\Auth\Http\Middleware\TenantContextMiddleware;
use App\Http\Middleware\DevelopmentApiOnly;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withCommands([\App\Console\Commands\DemoAcademyCommand::class, \App\Console\Commands\ProvisionAcademy::class])
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'ensure.user.active' => EnsureUserIsActive::class,
            'ensure.2fa.passed' => EnsureTwoFactorPassed::class,
            'tenant.context' => TenantContextMiddleware::class,
        ]);
        $middleware->prependToGroup('api', DevelopmentApiOnly::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, \Throwable $exception): bool =>
                $request->is('api/*') || $request->expectsJson()
        );
    })
    ->create();
