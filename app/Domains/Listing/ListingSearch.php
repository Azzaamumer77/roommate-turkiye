<?php

namespace App\Domains\Listing;

use App\Domains\Listing\Models\Listing;
use App\Domains\Occupancy\HouseholdSummary;
use App\Domains\Occupancy\Models\Occupancy;
use App\Domains\Property\Models\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class ListingSearch
{
    public const PER_PAGE = 24;

    public function __construct(private readonly HouseholdSummary $household) {}

    /**
     * @param  array<string, mixed>  $filters  validated input
     * @return LengthAwarePaginator<int, Listing>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Listing::query()->visible()->with(ListingPresenter::RELATIONS);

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
        if (isset($filters['university'])) {
            $this->university($query, (int) $filters['university']);
        }

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('rent'),
            'price_desc' => $query->orderByDesc('rent'),
            default => $query->orderByDesc('published_at'),
        };

        return $query->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * Homes the publisher marked as near the university, or where enough
     * consenting residents attend it for that to be public already. A search
     * can therefore never reveal a suppressed university.
     *
     * @param  Builder<Listing>  $query
     */
    private function university(Builder $query, int $universityId): void
    {
        $candidates = Occupancy::query()->current()->consented()
            ->where('university_id', $universityId)
            ->groupBy('property_id')
            ->havingRaw('count(*) >= ?', [(int) config('privacy.min_group')])
            ->pluck('property_id');

        $published = Property::query()->whereKey($candidates)->get()
            ->filter(fn (Property $property) => in_array(
                (string) $universityId,
                array_column($this->household->of($property)['universities']['groups'] ?? [], 'key'),
                true,
            ))
            ->pluck('id');

        $query->where(fn (Builder $q) => $q
            ->whereHas('property.universities', fn (Builder $u) => $u->whereKey($universityId))
            ->orWhereIn('property_id', $published));
    }
}
