<?php

namespace App\Http\Middleware;

use App\Domains\Identity\PublisherType;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Adding a home needs to know in what capacity the person advertises. */
class EnsurePublisherType
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->user()?->publisher_type, PublisherType::enabled(), true)) {
            return redirect()->route('my.onboarding');
        }

        return $next($request);
    }
}
