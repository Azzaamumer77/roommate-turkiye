<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const COOKIE = 'locale';

    /**
     * Public pages take their language from the URL, so a shared link always
     * opens in the language it was shared in. Other pages use the saved preference.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $isPublic = (bool) $route->getAction('public_page');
        $fromUrl = $route->parameter('locale');
        $preferred = $request->user()->locale ?? $request->cookie(self::COOKIE);
        $preferred = Locales::isSupported($preferred) ? $preferred : config('locales.default');

        if ($isPublic && Locales::isSupported($fromUrl)) {
            $locale = $fromUrl;
            Cookie::queue(self::COOKIE, $locale, 60 * 24 * 365);
        } elseif ($isPublic) {
            // The bare home page honours a saved preference.
            if ($route->getName() === 'home' && $preferred !== config('locales.default')) {
                return redirect(Locales::path('/', $preferred));
            }
            $locale = config('locales.default');
        } else {
            $locale = $preferred;
        }

        // Controllers receive route parameters by position, so drop the prefix.
        $route->forgetParameter('locale');
        app()->setLocale($locale);

        return $next($request);
    }
}
