<?php

namespace App\Domains\Listing;

use App\Domains\Listing\Models\Listing;
use App\Domains\Occupancy\HouseholdSummary;
use App\Domains\Property\Models\Bed;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\Room;
use App\Domains\Reference\Models\Language;
use App\Domains\Reference\Models\Nationality;
use App\Domains\Reference\Models\ReferenceModel;
use App\Domains\Reference\Models\University;
use Illuminate\Support\Collection;

/** The public view of a listing. Only what a visitor may see goes in here. */
final class ListingPresenter
{
    public const RELATIONS = [
        'type', 'publisher', 'property.province', 'property.district', 'property.neighborhood',
        'property.rooms.beds', 'property.universities:id',
    ];

    public function __construct(private readonly HouseholdSummary $household) {}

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
            'category' => $listing->type->code,
            'publisher_type' => $listing->publisher->publisher_type,
            'province' => $property->province->label(),
            'province_id' => $property->province_id,
            'district' => $district,
            'neighborhood' => $property->neighborhoodLabel() ?? $district,
            // Rounded to about a kilometre: the exact address is never sent.
            'lat' => round((float) ($property->latitude ?? $property->district->latitude), 2),
            'lng' => round((float) ($property->longitude ?? $property->district->longitude), 2),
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
            // Photo uploads arrive in the media phase.
            'images' => array_map(fn (int $n) => '/preview/scene-'.(($listing->id + $n) % 6 + 1).'.png', [0, 1, 2]),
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
            'description' => $listing->description,
            'description_lang' => $listing->text_locale,
            'amenities' => $property->amenities->map(fn (ReferenceModel $a) => $a->label())->values(),
            'rules' => $property->houseRules->map(fn (ReferenceModel $r) => $r->label())->values(),
            'household' => [
                'total' => $summary['total'],
                'gender_split' => $summary['gender_split'],
                'universities' => $this->named($summary['universities'], University::class),
                'nationalities' => $this->named($summary['nationalities'], Nationality::class),
                'languages' => $this->named($summary['languages'], Language::class),
            ],
        ];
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
     * Replaces reference ids in a suppressed distribution with names.
     *
     * @param  array{groups: list<array{key: string, count: int}>, other: int, contributors: int}|null  $distribution
     * @param  class-string<ReferenceModel>  $model
     * @return array{groups: list<array{key: string, count: int}>, other: int, contributors: int}|null
     */
    private function named(?array $distribution, string $model): ?array
    {
        if ($distribution === null) {
            return null;
        }

        $rows = $model::query()->whereKey(array_column($distribution['groups'], 'key'))->get()->keyBy('id');
        $distribution['groups'] = array_map(
            fn (array $group) => ['key' => $rows[(int) $group['key']]->label(), 'count' => $group['count']],
            $distribution['groups'],
        );

        return $distribution;
    }
}
