<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorPassed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $security = $user->securitySetting;
        if (! $security || ! $security->two_factor_enabled) {
            return $next($request);
        }

        $twoFactorPassed = (bool) $request->attributes->get('two_factor_passed', false);
        if (! $twoFactorPassed) {
            return response()->json([
                'success' => false,
                'message' => '2FA verification is required for this action.',
            ], 403);
        }

        return $next($request);
    }
}
