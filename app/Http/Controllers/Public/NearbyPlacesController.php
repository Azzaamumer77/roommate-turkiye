<?php

namespace App\Http\Controllers\Public;

use App\Domains\Listing\Models\Listing;
use App\Domains\Places\NearbyPlaces;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Nearby places for a listing page, fetched after the page has loaded so the
 * listing itself never waits for them. Same visibility rule as the page.
 */
class NearbyPlacesController extends Controller
{
    public function __invoke(Request $request, Listing $listing, NearbyPlaces $nearby): JsonResponse
    {
        abort_unless($listing->isVisible() || ($request->user() !== null && Gate::allows('view', $listing)), 404);

        return response()
            ->json($nearby->forProperty($listing->property))
            ->header('Cache-Control', 'private, max-age=300');
    }
}
