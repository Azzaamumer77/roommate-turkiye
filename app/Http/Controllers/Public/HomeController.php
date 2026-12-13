<?php

namespace App\Http\Controllers\Public;

use App\Domains\Preview\PreviewCatalog;
use App\Http\Controllers\Controller;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(PreviewCatalog $catalog): Response
    {
        $listings = $catalog->all();

        return Inertia::render('public/home', [
            'featured' => array_slice(array_reverse($listings), -6),
            'universities' => PreviewCatalog::UNIVERSITIES,
            'provinces' => array_values(array_unique(array_column($listings, 'province'))),
            'categories' => PreviewCatalog::CATEGORIES,
        ])->withViewData('seo', Seo::page('/', __('ui')['brand.tagline'], __('ui')['home.subtitle']));
    }
}
