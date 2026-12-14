<?php

namespace App\Domains\Listing;

use App\Domains\Listing\Models\Listing;
use App\Domains\Occupancy\HouseholdSummary;
use App\Domains\Occupancy\Models\ResidentCount;
use App\Domains\Property\Models\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class ListingSearch
{
    public const PER_PAGE = 24;

    /** The map shows this many of the matches at most. */
    public const MAP_LIMIT = 500;

    public function __construct(private readonly HouseholdSummary $household) {}

    /**
     * @param  array<string, mixed>  $filters  validated input
     * @return LengthAwarePaginator<int, Listing>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->query($filters)->with(ListingPresenter::RELATIONS)->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * The same matches as the list, in the same order, for the map.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Listing>
     */
    /**
     * The latest public listings, for the home page.
     *
     * @return Collection<int, Listing>
     */
    public function newest(int $limit): Collection
    {
        return $this->query([])->with(ListingPresenter::RELATIONS)->limit($limit)->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Listing>
     */
    public function forMap(array $filters): Collection
    {
        return $this->query($filters)
            ->with(['type', 'property.district', 'property.neighborhood', 'property.photos'])
            ->limit(self::MAP_LIMIT)->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Listing>
     */
    private function query(array $filters): Builder
    {
        $query = Listing::query()->visible();

        $property = array_filter([
            'province_id' => $filters['province'] ?? null,
            'district_id' => $filters['district'] ?? null,
            'neighborhood_id' => $filters['neighborhood'] ?? null,
        ]);
        if ($property !== []) {
            $query->whereHas('property', fn (Builder $q) => $q->where($property));
        }
        if (isset($filters['category'])) {
            $query->whereHas('type', fn (Builder $q) => $q->where('code', $filters['category']));
        }
        if (isset($filters['gender'])) {
            $query->where('gender_preference', $filters['gender'] === 'mixed' ? 'any' : $filters['gender']);
        }

        foreach (['rent_min' => ['rent', '>='], 'rent_max' => ['rent', '<='], 'deposit_max' => ['deposit', '<='], 'commission_max' => ['commission', '<=']] as $key => [$column, $operator]) {
            if (isset($filters[$key])) {
                $query->where($column, $operator, (int) $filters[$key]);
            }
        }

        if (! empty($filters['bills_included'])) {
            $query->where('bills_included', true);
        }
        if (! empty($filters['furnished'])) {
            $query->whereHas('property', fn (Builder $q) => $q->where('furnished', '!=', 'none'));
        }
        if (isset($filters['available_by'])) {
            $query->whereDate('available_from', '<=', $filters['available_by']);
        }
        if (! empty($filters['free_beds'])) {
            $free = fn (Builder $q) => $q->where('is_available', true)->where('occupancy_status', 'vacant');
            $query->where(fn (Builder $q) => $q
                ->where(fn (Builder $one) => $one->whereNotNull('listings.bed_id')->whereHas('bed', $free))
                ->orWhere(fn (Builder $any) => $any->whereNull('listings.bed_id')->whereNull('listings.room_id')->whereHas('property.rooms.beds', $free))
                ->orWhere(fn (Builder $room) => $room->whereNull('listings.bed_id')->whereHas('room.beds', $free)));
        }
        if (isset($filters['university'])) {
            $this->university($query, (int) $filters['university']);
        }

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('rent'),
            'price_desc' => $query->orderByDesc('rent'),
            default => $query->orderByDesc('published_at'),
        };

        return $query->orderByDesc('id');
    }

    /**
     * Homes the publisher marked as near the university, or where enough
     * residents are reported to attend it for that to be public already. A search
     * can therefore never reveal a suppressed university.
     *
     * @param  Builder<Listing>  $query
     */
    private function university(Builder $query, int $universityId): void
    {
        $candidates = ResidentCount::query()
            ->where('category', 'university')
            ->where('reference_id', $universityId)
            ->where('residents', '>=', (int) config('privacy.min_group'))
            ->pluck('property_id');

        $published = Property::query()->whereKey($candidates)->get()
            ->filter(fn (Property $property) => isset($this->household->of($property)['universities'][$universityId]))
            ->pluck('id');

        $query->where(fn (Builder $q) => $q
            ->whereHas('property.universities', fn (Builder $u) => $u->whereKey($universityId))
            ->orWhereIn('property_id', $published));
    }
}
