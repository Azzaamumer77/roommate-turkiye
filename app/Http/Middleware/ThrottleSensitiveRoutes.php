<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits per address for the account forms the authentication package leaves
 * open. Signing in is limited separately.
 */
class ThrottleSensitiveRoutes
{
    /** Route name => attempts allowed in ten minutes. */
    private const LIMITS = ['register.store' => 5, 'password.email' => 5, 'password.update' => 10];

    public function handle(Request $request, Closure $next): Response
    {
        $name = $request->route()?->getName();

        if (isset(self::LIMITS[$name])) {
            $key = "sensitive:$name|{$request->ip()}";
            abort_if(RateLimiter::tooManyAttempts($key, self::LIMITS[$name]), 429);
            RateLimiter::hit($key, 600);
        }

        return $next($request);
    }
}
