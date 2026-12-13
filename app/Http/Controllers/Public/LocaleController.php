<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class LocaleController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(Locales::codes())],
            'path' => ['nullable', 'string', 'max:2000', 'regex:#^/(?![/\\\\])#'],
        ]);

        $request->user()?->forceFill(['locale' => $data['locale']])->save();
        Cookie::queue(SetLocale::COOKIE, $data['locale'], 60 * 24 * 365);

        $path = $data['path'] ?? '/';
        [$pathname, $query] = array_pad(explode('?', $path, 2), 2, null);
        $pathname = Locales::strip($pathname);

        if ($pathname === '/' || preg_match('#^/(ilanlar|ilan/[^/]+|kaydedilenler)$#', $pathname)) {
            $pathname = Locales::path($pathname, $data['locale']);
        }

        // A full reload is needed so <html lang/dir> and fonts change too.
        return Inertia::location($pathname.($query ? '?'.$query : ''));
    }
}
