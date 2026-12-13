<?php

namespace App\Http\Controllers\Public;

use App\Domains\Reference\Models\District;
use App\Domains\Reference\Models\Neighborhood;
use App\Domains\Reference\Options;
use App\Http\Controllers\Controller;
use App\Support\Locales;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(Request $request)
    {
        if (Locales::isSupported($request->query('lang'))) {
            app()->setLocale((string) $request->query('lang'));
        }
    }

    public function districts(Request $request, Options $options): JsonResponse
    {
        return response()->json($options->of(
            District::query()->active()->where('province_id', $request->integer('province')),
        ));
    }

    public function neighborhoods(Request $request, Options $options): JsonResponse
    {
        return response()->json($options->of(
            Neighborhood::query()->active()->where('district_id', $request->integer('district')),
        ));
    }
}
