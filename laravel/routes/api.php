<?php

declare(strict_types=1);

use App\Modules\AccessControl\Http\Controllers\Api\V1\AdminRoleController;
use App\Modules\Auth\Http\Controllers\Api\V1\AuthController;
use App\Modules\Auth\Http\Controllers\Api\V1\ProfileController;
use App\Modules\Auth\Http\Controllers\Api\V1\SessionController;
use App\Modules\Auth\Http\Controllers\Api\V1\TwoFactorController;
use App\Modules\SaaS\Http\Controllers\Api\V1\TenantAdminController;
use App\Modules\SaaS\Http\Controllers\Api\V1\TenantOnboardingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/saas/onboard', [TenantOnboardingController::class, 'onboard']);

    Route::prefix('auth')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:3,15');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:3,15');

        Route::middleware(['auth:sanctum', 'ensure.user.active'])->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::post('/2fa/enable', [TwoFactorController::class, 'enable']);
            Route::post('/2fa/verify', [TwoFactorController::class, 'verify'])->middleware('throttle:5,10');
            Route::post('/2fa/disable', [TwoFactorController::class, 'disable']);
        });
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])->group(function (): void {
        Route::get('/me', [ProfileController::class, 'me']);
        Route::get('/me/profile', [ProfileController::class, 'show']);
        Route::put('/me/profile', [ProfileController::class, 'update']);

        Route::get('/me/sessions', [SessionController::class, 'index']);
        Route::delete('/me/sessions/{tokenId}', [SessionController::class, 'destroy']);
        Route::delete('/me/sessions', [SessionController::class, 'destroyAllExceptCurrent']);
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context', 'ensure.2fa.passed', 'can:roles.manage'])->prefix('admin')->group(function (): void {
        Route::get('/roles', [AdminRoleController::class, 'index']);
        Route::post('/roles', [AdminRoleController::class, 'store']);
        Route::put('/roles/{role}', [AdminRoleController::class, 'update']);
        Route::delete('/roles/{role}', [AdminRoleController::class, 'destroy']);
        Route::put('/roles/{role}/permissions', [AdminRoleController::class, 'syncPermissions']);
        Route::put('/users/{user}/roles', [AdminRoleController::class, 'syncUserRoles']);
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context', 'ensure.2fa.passed'])->prefix('tenant')->group(function (): void {
        Route::get('/current', [TenantAdminController::class, 'showCurrent']);
        Route::post('/domains', [TenantAdminController::class, 'attachDomain'])->middleware('can:roles.manage');
    });
});
