<?php

namespace App\Domains\Listing;

use App\Domains\Listing\Models\Listing;
use App\Domains\Media\Models\PropertyPhoto;
use App\Domains\Occupancy\HouseholdSummary;
use App\Domains\Property\Models\Bed;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\Room;
use App\Domains\Property\NearbyUniversities;
use App\Domains\Reference\Models\Language;
use App\Domains\Reference\Models\Nationality;
use App\Domains\Reference\Models\ReferenceModel;
use App\Domains\Reference\Models\University;
use App\Support\WhatsApp;
use Illuminate\Support\Collection;

/** The public view of a listing. Only what a visitor may see goes in here. */
final class ListingPresenter
{
    public const RELATIONS = [
        'type', 'publisher', 'property.province', 'property.district', 'property.neighborhood',
        'property.rooms.beds', 'property.universities:id', 'property.photos',
    ];

    public function __construct(private readonly HouseholdSummary $household, private readonly NearbyUniversities $nearby) {}

    /** @return array<string, mixed> */
    public function card(Listing $listing): array
    {
        $listing->loadMissing(self::RELATIONS);
        $property = $listing->property;
        $rooms = $this->rooms($listing);
        $freeBeds = $rooms->flatMap(fn (Room $r) => $r->beds)
            ->filter(fn (Bed $b) => $b->isFree() && ($listing->bed_id === null || $b->id === $listing->bed_id));
        $freeRooms = $rooms->filter(fn (Room $r) => $r->is_available && $r->beds->every(fn (Bed $b) => $b->isFree()));
        $district = $property->district->label();

        return [
            'id' => $listing->id,
            'slug' => $this->slug($listing),
            'title' => $listing->title,
            // Entered by the publisher; shown as reported.
            'residents' => $property->residents_total,
            'category' => $listing->type->code,
            'publisher_type' => $listing->publisher->publisher_type,
            'province' => $property->province->label(),
            'province_id' => $property->province_id,
            'district' => $district,
            'neighborhood' => $property->neighborhoodLabel() ?? $district,
            ...$this->location($property),
            'rent' => (float) $listing->rent,
            'deposit' => (float) $listing->deposit,
            'commission' => (float) $listing->commission,
            'bills_included' => (bool) $listing->bills_included,
            'furnished' => $property->furnished !== 'none',
            'gender' => $listing->gender_preference === 'any' ? 'mixed' : $listing->gender_preference,
            'free_rooms' => $listing->bed_id === null ? $freeRooms->count() : 0,
            'free_beds' => $freeBeds->count(),
            'available_from' => $listing->available_from->toDateString(),
            'min_months' => $listing->min_stay_months,
            // Compatibility needs the questionnaire of a later phase.
            'match' => null,
            'match_factors' => (object) [],
            'images' => $this->images($listing),
            'is_sample' => (bool) $listing->is_sample,
        ];
    }

    /** @return array<string, mixed> */
    public function detail(Listing $listing): array
    {
        $card = $this->card($listing);
        $property = $listing->property->loadMissing(['amenities', 'houseRules']);
        $summary = $this->household->of($property);

        return [
            ...$card,
            'universities' => $this->nearby->of($property),
            'description' => $listing->description,
            'description_lang' => $listing->text_locale,
            'whatsapp' => WhatsApp::digits($listing->whatsapp),
            'amenities' => $property->amenities->map(fn (ReferenceModel $a) => $a->label())->values(),
            'rules' => $property->houseRules->map(fn (ReferenceModel $r) => $r->label())->values(),
            'household' => [
                'total' => $summary['total'],
                'universities' => $this->named($summary['universities'], University::class),
                'nationalities' => $this->named($summary['nationalities'], Nationality::class),
                'languages' => $this->named($summary['languages'], Language::class),
            ],
        ];
    }

    /**
     * What the search map needs for one listing, and nothing more.
     *
     * @return array<string, mixed>
     */
    public function marker(Listing $listing): array
    {
        $property = $listing->property;

        return [
            'id' => $listing->id,
            'slug' => $this->slug($listing),
            'category' => $listing->type->code,
            'district' => $property->district->label(),
            'neighborhood' => $property->neighborhoodLabel() ?? $property->district->label(),
            'rent' => (float) $listing->rent,
            'image' => $this->images($listing)[0]['thumb'] ?? null,
            ...$this->location($property),
        ];
    }

    /**
     * The public point of the home ("area"), or without a pin the centre of its
     * district ("district"). Private coordinates are never read here.
     *
     * @return array{lat: float|null, lng: float|null, location: 'area'|'district'}
     */
    private function location(Property $property): array
    {
        $area = $property->public_latitude !== null;
        $lat = $area ? $property->public_latitude : $property->district->latitude;
        $lng = $area ? $property->public_longitude : $property->district->longitude;

        return [
            'lat' => $lat === null ? null : (float) $lat,
            'lng' => $lng === null ? null : (float) $lng,
            'location' => $area ? 'area' : 'district',
        ];
    }

    /**
     * The home's photos, cover first. A listing without photos has none.
     *
     * @return list<array{large: string, card: string, thumb: string}>
     */
    private function images(Listing $listing): array
    {
        $photos = array_values($listing->property->photos->map(fn (PropertyPhoto $p) => $p->urls())->all());

        return $photos === [] && $listing->is_sample ? $this->illustrations($listing) : $photos;
    }

    /**
     * Stock pictures (public/images/site/CREDITS.md) for made-up homes only: a
     * real listing never shows a photo of somewhere else.
     *
     * @return list<array{large: string, card: string, thumb: string}>
     */
    private function illustrations(Listing $listing): array
    {
        $names = array_unique([$listing->type->code, ['apartment', 'studio', 'private_room'][$listing->id % 3], 'hero']);

        return array_values(array_map(function (string $name) {
            $url = asset("images/site/$name.webp");

            return ['large' => $url, 'card' => $url, 'thumb' => $url];
        }, array_filter($names, fn (string $name) => is_file(public_path("images/site/$name.webp")))));
    }

    public function slug(Listing $listing): string
    {
        $property = $listing->property;
        $words = str(($property->neighborhood->name ?? $property->neighborhood_name).' '.$property->district->name.' '.$listing->type->code)
            ->replace('_', ' ')->slug();

        return "$words-{$listing->id}";
    }

    /** @return Collection<int, Room> */
    private function rooms(Listing $listing): Collection
    {
        /** @var Property $property */
        $property = $listing->property;

        return $listing->room_id === null ? $property->rooms : $property->rooms->where('id', $listing->room_id)->values();
    }

    /**
     * Replaces reference ids in the published groups with names.
     *
     * @param  array<int, int>  $groups
     * @param  class-string<ReferenceModel>  $model
     * @return list<array{name: string, count: int}>
     */
    private function named(array $groups, string $model): array
    {
        $rows = $model::query()->whereKey(array_keys($groups))->get()->keyBy('id');
        $named = [];

        foreach ($groups as $id => $count) {
            if (isset($rows[$id])) {
                $named[] = ['name' => $rows[$id]->label(), 'count' => $count];
            }
        }

        return $named;
    }
}
