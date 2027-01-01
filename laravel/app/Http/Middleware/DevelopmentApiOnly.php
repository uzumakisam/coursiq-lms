<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The implementation pack has unfinished authentication and payment controls.
 * Expose its API only for local development and tests, not production.
 */
class DevelopmentApiOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $localEnvironment = app()->environment('local', 'testing');
        $loopback = in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true);

        if (! $localEnvironment || ! $loopback) {
            return response()->json([
                'success' => false,
                'message' => 'Coursiq API is restricted to local development and tests.',
            ], 503);
        }

        return $next($request);
    }
}
