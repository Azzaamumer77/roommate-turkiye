<?php

namespace App\Domains\Occupancy;

use App\Domains\Occupancy\Models\Occupancy;
use App\Domains\Property\Models\Property;

/**
 * What the public may learn about who lives in a home. Only consenting current
 * residents are counted, and small groups are suppressed.
 */
final class HouseholdSummary
{
    public function __construct(private readonly AggregateSuppressor $suppressor) {}

    /**
     * Group keys are reference ids; the caller turns them into names.
     *
     * @return array{total: int, gender_split: array{male: int, female: int}|null, universities: mixed, nationalities: mixed, languages: mixed}
     */
    public function of(Property $property): array
    {
        $current = $property->occupancies()->current()->get(['id']);
        $consented = $property->occupancies()->current()->consented()->with('languages:id')->get();
        $genders = $consented->countBy('gender');

        return [
            'total' => $current->count(),
            'gender_split' => $this->suppressor->genderSplit((int) $genders->get('male', 0), (int) $genders->get('female', 0)),
            'universities' => $this->suppressor->distribution(array_values($consented->pluck('university_id')->filter()->map(fn ($id) => (string) $id)->all())),
            'nationalities' => $this->suppressor->distribution(array_values($consented->pluck('nationality_id')->filter()->map(fn ($id) => (string) $id)->all())),
            'languages' => $this->suppressor->distribution(array_values($consented->flatMap(fn (Occupancy $o) => $o->languages->pluck('id'))->map(fn ($id) => (string) $id)->all())),
        ];
    }
}
