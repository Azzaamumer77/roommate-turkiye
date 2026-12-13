<?php

namespace App\Http\Controllers\Public;

use App\Domains\Listing\ListingPresenter;
use App\Domains\Listing\Models\Listing;
use App\Http\Controllers\Controller;
use App\Support\Locales;
use App\Support\Seo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SavedController extends Controller
{
    public function __invoke(): Response
    {
        // Saved ids still live in the browser; the cards are fetched by id.
        return Inertia::render('public/saved')
            ->withViewData('seo', Seo::page('/kaydedilenler', __('ui')['saved.title'], __('ui')['home.subtitle']));
    }

    public function cards(Request $request, ListingPresenter $presenter): JsonResponse
    {
        if (Locales::isSupported($request->query('lang'))) {
            app()->setLocale((string) $request->query('lang'));
        }

        $ids = array_slice(array_filter(array_map(intval(...), explode(',', (string) $request->query('ids')))), 0, 50);

        return response()->json(
            Listing::query()->visible()->whereKey($ids)->with(ListingPresenter::RELATIONS)->get()
                ->map(fn (Listing $l) => $presenter->card($l))->values(),
        );
    }
}
