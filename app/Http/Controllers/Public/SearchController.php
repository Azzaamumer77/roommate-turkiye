<?php

namespace App\Http\Controllers\Public;

use App\Domains\Preview\ListingFilter;
use App\Domains\Preview\PreviewCatalog;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchRequest;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function __invoke(SearchRequest $request, PreviewCatalog $catalog, ListingFilter $filter): Response
    {
        $all = $catalog->all();
        $filters = $request->filters();

        return Inertia::render('public/search', [
            'listings' => $filter->apply($all, $filters),
            'filters' => (object) $filters,
            'options' => [
                'categories' => PreviewCatalog::CATEGORIES,
                'universities' => PreviewCatalog::UNIVERSITIES,
                'locations' => array_map(
                    fn (array $l) => ['province' => $l['province'], 'district' => $l['district'], 'neighborhood' => $l['neighborhood']],
                    $all,
                ),
            ],
        ])->withViewData('seo', Seo::page('/ilanlar', __('ui')['search.title'], __('ui')['home.subtitle']));
    }
}
