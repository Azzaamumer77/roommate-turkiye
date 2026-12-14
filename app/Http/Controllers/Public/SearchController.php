<?php

namespace App\Http\Controllers\Public;

use App\Domains\Analytics\EventName;
use App\Domains\Analytics\EventRecorder;
use App\Domains\Listing\ListingPresenter;
use App\Domains\Listing\ListingSearch;
use App\Domains\Listing\Models\Listing;
use App\Domains\Reference\Catalog;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchRequest;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function __invoke(SearchRequest $request, ListingSearch $search, ListingPresenter $presenter, Catalog $catalog, EventRecorder $events): Response
    {
        $filters = $request->filters();
        $page = $search->paginate($filters);

        $criteria = array_diff_key($filters, ['view' => true, 'sort' => true]);
        if ($criteria !== [] && $page->currentPage() === 1) {
            $events->record(EventName::SearchPerformed, null, [...$criteria, 'results' => $page->total()]);
        }

        return Inertia::render('public/search', [
            'listings' => array_map(fn (Listing $l) => $presenter->card($l), $page->items()),
            // Only fetched when the map is asked for.
            'markers' => ($filters['view'] ?? 'list') === 'map'
                ? $search->forMap($filters)->map(fn (Listing $l) => $presenter->marker($l))->values()
                : null,
            'total' => $page->total(),
            'pages' => ['previous' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()],
            'filters' => (object) $filters,
            'options' => [
                'categories' => $catalog->categories(),
                'provinces' => $catalog->provinces(),
                'universities' => $catalog->universities(),
            ],
        ])->withViewData('seo', Seo::page('/ilanlar', __('ui')['search.title'], __('ui')['home.subtitle']));
    }
}
