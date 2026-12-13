<?php

namespace App\Http\Controllers\Account;

use App\Domains\Occupancy\Models\Occupancy;
use App\Domains\Occupancy\OccupancyRegistrar;
use App\Domains\Property\Models\Property;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Current residents of a property. No names are collected. */
class OccupancyController extends Controller
{
    public function __construct(private readonly OccupancyRegistrar $registrar) {}

    public function store(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('update', $property);

        $data = $request->validate([
            'bed_id' => ['nullable', 'integer', Rule::exists('beds', 'id')->whereIn('room_id', $property->rooms()->pluck('id')->all())],
            'university_id' => ['nullable', 'integer', 'exists:universities,id'],
            'nationality_id' => ['nullable', 'integer', 'exists:nationalities,id'],
            'gender' => ['nullable', Rule::in(['female', 'male'])],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'languages' => ['array', 'max:8'],
            'languages.*' => ['integer', 'exists:languages,id'],
            'consent' => ['required', 'boolean'],
        ]);

        $this->registrar->register(
            $property,
            collect($data)->except(['languages', 'consent'])->filter()->all(),
            array_values($data['languages'] ?? []),
            (bool) $data['consent'],
            $request->user()->id,
        );

        return back();
    }

    public function end(Occupancy $occupancy): RedirectResponse
    {
        Gate::authorize('update', $occupancy->property);
        $this->registrar->end($occupancy);

        return back();
    }

    public function withdraw(Occupancy $occupancy): RedirectResponse
    {
        Gate::authorize('update', $occupancy->property);
        $this->registrar->withdrawConsent($occupancy);

        return back();
    }
}
