<?php

namespace App\Http\Controllers\Account;

use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingWorkflow;
use App\Domains\Property\Models\Bed;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\Room;
use App\Domains\Reference\Models;
use App\Domains\Reference\Options;
use App\Http\Controllers\Controller;
use App\Http\Requests\PropertyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    public function __construct(private readonly Options $options) {}

    public function create(): Response
    {
        return Inertia::render('account/property-form', ['property' => null, 'options' => $this->options()]);
    }

    public function store(PropertyRequest $request): RedirectResponse
    {
        $property = DB::transaction(function () use ($request) {
            $property = new Property($request->attributesForProperty());
            $property->owner_id = $request->user()->id;
            $property->save();
            $this->syncRelated($property, $request);

            return $property;
        });

        return to_route('my.properties.edit', $property);
    }

    public function edit(Property $property): Response
    {
        Gate::authorize('update', $property);
        $property->load(['rooms.beds', 'rooms.amenities', 'amenities', 'houseRules', 'universities']);
        $residents = $property->occupancies()->with(['consents', 'university', 'nationality'])->latest('id')->get();

        return Inertia::render('account/property-form', [
            'property' => [
                ...$property->only(['id', 'title', 'description', 'property_type_id', 'province_id', 'district_id', 'neighborhood_id', 'neighborhood_name', 'address', 'latitude', 'longitude', 'total_rooms', 'bedrooms', 'bathrooms', 'floor', 'furnished', 'heating']),
                'amenities' => $property->amenities->pluck('id'),
                'house_rules' => $property->houseRules->pluck('id'),
                'universities' => $property->universities->pluck('id'),
                'rooms' => $property->rooms->map(fn (Room $room) => [
                    ...$room->only(['id', 'name', 'room_type', 'is_private', 'gender_preference', 'capacity', 'is_available', 'furnished']),
                    'amenities' => $room->amenities->pluck('id'),
                    'beds' => $room->beds->map(fn (Bed $bed) => $bed->only(['id', 'label', 'bed_type', 'bunk_position', 'is_available', 'occupancy_status'])),
                ]),
                'residents' => $residents->map(fn ($o) => [
                    'id' => $o->id,
                    'bed_id' => $o->bed_id,
                    'gender' => $o->gender,
                    'university' => $o->university?->label(),
                    'nationality' => $o->nationality?->label(),
                    'starts_on' => $o->starts_on->toDateString(),
                    'ends_on' => $o->ends_on?->toDateString(),
                    'consented' => $o->consents->contains(fn ($c) => $c->withdrawn_at === null),
                ]),
            ],
            'options' => $this->options(),
        ]);
    }

    public function update(PropertyRequest $request, Property $property, ListingWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('update', $property);

        DB::transaction(function () use ($request, $property, $workflow) {
            $property->fill($request->attributesForProperty());
            $moved = $property->isDirty(['province_id', 'district_id', 'neighborhood_id', 'neighborhood_name']);
            $property->save();
            $this->syncRelated($property, $request);

            // A home that moved must be looked at again.
            if ($moved) {
                $property->listings()->whereNull('archived_at')
                    ->whereIn('status', [ListingStatus::Approved->value, ListingStatus::Published->value, ListingStatus::Paused->value])
                    ->get()
                    ->each(fn ($listing) => $workflow->transition($listing, ListingStatus::Submitted, $request->user(), 'location_changed'));
            }
        });

        return back();
    }

    private function syncRelated(Property $property, PropertyRequest $request): void
    {
        $property->amenities()->sync($request->validated('amenities', []));
        $property->houseRules()->sync($request->validated('house_rules', []));
        $property->universities()->sync($request->validated('universities', []));
    }

    /** @return array<string, mixed> */
    private function options(): array
    {
        return [
            'types' => $this->options->of(Models\PropertyType::query()->active()->orderBy('position'), false),
            'provinces' => $this->options->of(Models\Province::query()->active()),
            'amenities' => $this->options->of(Models\Amenity::query()->active()->where('scope', 'property')->orderBy('position'), false),
            'roomAmenities' => $this->options->of(Models\Amenity::query()->active()->where('scope', 'room')->orderBy('position'), false),
            'houseRules' => $this->options->of(Models\HouseRule::query()->active()->orderBy('position'), false),
            'universities' => $this->options->of(Models\University::query()->active()),
            'nationalities' => $this->options->of(Models\Nationality::query()->active()),
            'languages' => $this->options->of(Models\Language::query()->active()),
        ];
    }
}
