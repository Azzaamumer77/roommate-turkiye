<?php

namespace App\Http\Controllers\Public;

use App\Domains\Listing\ListingPresenter;
use App\Domains\Listing\Models\Listing;
use App\Http\Controllers\Controller;
use App\Support\Locales;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Cards for the saved and recently viewed ids kept in the browser. */
class ListingCardController extends Controller
{
    public function __invoke(Request $request, ListingPresenter $presenter): JsonResponse
    {
        if (Locales::isSupported($request->query('lang'))) {
            app()->setLocale((string) $request->query('lang'));
        }

        $list = $request->query('ids');
        $ids = array_slice(array_filter(array_map(intval(...), explode(',', is_string($list) ? $list : ''))), 0, 50);

        return response()->json(
            Listing::query()->visible()->whereKey($ids)->with(ListingPresenter::RELATIONS)->get()
                ->map(fn (Listing $l) => $presenter->card($l))->values(),
        );
    }
}
