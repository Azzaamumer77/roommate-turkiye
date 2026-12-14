<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

/** Static pages. The legal ones stay placeholders until reviewed text exists. */
class InfoController extends Controller
{
    /** Address => page key. */
    public const PAGES = [
        'hakkimizda' => 'about', 'iletisim' => 'contact', 'yardim' => 'help', 'ilan-rehberi' => 'guidelines',
        'kosullar' => 'terms', 'gizlilik' => 'privacy', 'cerezler' => 'cookies',
    ];

    public function __invoke(): Response
    {
        $slug = str(request()->path())->afterLast('/')->toString();
        $page = self::PAGES[$slug] ?? abort(404);

        return Inertia::render('public/info', ['page' => $page])
            ->withViewData('seo', Seo::page("/$slug", __('ui')["info.${page}_title"], __('ui')['home.subtitle']));
    }
}
