<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DevelopmentApiOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('production') && config('academy.hosted') === true) {
            abort_unless(!config('app.debug') && $request->isSecure()
                && $request->getSchemeAndHttpHost() === rtrim(config('app.url'), '/'), 503);
            $uri = $request->route()->uri();
            abort_unless(str_starts_with($uri, 'api/v1/') && in_array($request->method().' '.substr($uri, 7), [
                'POST auth/login', 'POST auth/logout', 'GET me', 'GET courses',
                'GET courses/{course}/lessons', 'GET courses/lessons/{lesson}',
                'POST courses/lessons/{lesson}/complete', 'PUT courses/{course}',
                'GET enrollments/me', 'POST enrollments', 'GET tenant/users',
                'POST tenant/users', 'PATCH tenant/users/{user}/status',
                'GET academy/studio', 'POST academy/studio',
                'GET academy/studio/{course}', 'PUT academy/studio/{course}',
                'GET academy/{course}/final', 'POST academy/{course}/final',
                'POST academy/{course}/checkout', 'POST billing/stripe',
            ], true), 404);
            if ($uri === 'api/v1/tenant/users' && $request->isMethod('post')) {
                $request->validate(['roles'=>'required|array|size:1','roles.*'=>'in:student,instructor',
                    'password'=>'required|string|min:14|max:72','status'=>'sometimes|in:active']);
            }
            if ($uri === 'api/v1/courses/{course}' && $request->isMethod('put')) {
                abort_if(array_diff(array_keys($request->all()), ['status']), 422);
                $request->validate(['status'=>'required|in:draft,published']);
            }
            $response = $next($request);
            $response->headers->set('Cache-Control','private, no-store');
            return $response;
        }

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
