<?php

namespace App\Http\Controllers\Public;

use App\Domains\Preview\PreviewCatalog;
use App\Http\Controllers\Controller;
use App\Support\Locales;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ListingController extends Controller
{
    public function show(string $slug, PreviewCatalog $catalog): Response|RedirectResponse
    {
        abort_unless(preg_match('/-(\d{1,9})$/', $slug, $matches) === 1, 404);
        $listing = $catalog->find((int) $matches[1]);
        abort_if($listing === null, 404);

        $path = '/ilan/'.$listing['slug'];

        if ($slug !== $listing['slug']) {
            return redirect(Locales::path($path, app()->getLocale()), 301);
        }

        $title = __('ui')['category.'.$listing['category']].' · '.$listing['neighborhood'].', '.$listing['district'];
        $price = number_format($listing['rent'], 0, ',', '.').' TL';

        return Inertia::render('public/listing', [
            'listing' => $listing,
            'universities' => PreviewCatalog::UNIVERSITIES,
        ])->withViewData('seo', Seo::page($path, $title.' · '.$price, $listing['description'], $listing['images'][0]));
    }
}
