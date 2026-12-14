<?php

namespace App\Domains\Occupancy;

use App\Domains\Occupancy\Models\ResidentCount;
use App\Domains\Property\Models\Property;

/** What the public may learn about who lives in a home, as its publisher reported it. */
final class HouseholdSummary
{
    public function __construct(private readonly AggregateSuppressor $suppressor) {}

    /**
     * Group keys are reference ids; the caller turns them into names.
     *
     * @return array{total: int|null, universities: array<int, int>, nationalities: array<int, int>, languages: array<int, int>}
     */
    public function of(Property $property): array
    {
        $rows = $property->residentCounts()->whereNotNull('reference_id')->orderByDesc('residents')->get();
        $group = fn (string $category): array => $rows->where('category', $category)
            ->mapWithKeys(fn (ResidentCount $row) => [(int) $row->reference_id => $row->residents])
            ->all();

        return $this->suppressor->publish(
            $property->residents_total,
            $group('university'),
            $group('nationality'),
            $group('language'),
        );
    }
}
