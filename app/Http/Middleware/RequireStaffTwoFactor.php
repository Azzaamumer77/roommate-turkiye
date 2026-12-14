<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** When required, staff need a second factor or a passkey to use the admin area. */
class RequireStaffTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (config('security.staff_two_factor') && $user !== null
            && $user->two_factor_confirmed_at === null && ! $user->passkeys()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('ui')['security.staff_two_factor']]);

            return redirect()->route('security.edit');
        }

        return $next($request);
    }
}
