<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        if (app()->environment('production')) {
            abort_unless($user->status === 'active' && $user->email_verified_at && $user->tenant?->status === 'active'
                && $user->currentAccessToken()?->name === 'verified-academy'
                && $user->currentAccessToken()->expires_at?->isFuture(), 403);
        }

        if ($user->status !== 'active' && $user->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Account is not active.'], 423);
        }

        return $next($request);
    }
}
