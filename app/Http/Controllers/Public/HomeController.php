<?php

namespace App\Http\Controllers\Public;

use App\Domains\Listing\ListingPresenter;
use App\Domains\Listing\ListingSearch;
use App\Domains\Listing\Models\Listing;
use App\Domains\Reference\Catalog;
use App\Http\Controllers\Controller;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(ListingSearch $search, ListingPresenter $presenter, Catalog $catalog): Response
    {
        return Inertia::render('public/home', [
            'featured' => array_map(fn (Listing $l) => $presenter->card($l), array_slice($search->paginate([])->items(), 0, 6)),
            'universities' => $catalog->universities(),
            'provinces' => $catalog->provinces(),
            'categories' => $catalog->categories(),
        ])->withViewData('seo', Seo::page('/', __('ui')['brand.tagline'], __('ui')['home.subtitle']));
    }
}
