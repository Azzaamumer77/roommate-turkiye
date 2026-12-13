<?php

namespace App\Domains\Occupancy;

use App\Domains\Listing\ListingRuleViolation;
use App\Domains\Occupancy\Models\Occupancy;
use App\Domains\Property\Models\Bed;
use App\Domains\Property\Models\Property;
use Illuminate\Support\Facades\DB;

final class OccupancyRegistrar
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<int>  $languageIds
     */
    public function register(Property $property, array $attributes, array $languageIds, bool $consented, ?int $recordedBy): Occupancy
    {
        return DB::transaction(function () use ($property, $attributes, $languageIds, $consented, $recordedBy) {
            $bed = isset($attributes['bed_id'])
                ? Bed::query()->lockForUpdate()->whereHas('room', fn ($q) => $q->where('property_id', $property->id))->findOrFail((int) $attributes['bed_id'])
                : null;

            if ($bed !== null) {
                $attributes['room_id'] = $bed->room_id;
                $end = $attributes['ends_on'] ?? '9999-12-31';
                $overlaps = Occupancy::query()
                    ->where('bed_id', $bed->id)
                    ->where('starts_on', '<=', $end)
                    ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $attributes['starts_on']))
                    ->exists();

                if ($overlaps) {
                    throw new ListingRuleViolation('bed_occupied');
                }
            }

            $occupancy = $property->occupancies()->create($attributes);
            $occupancy->languages()->sync($languageIds);

            if ($consented) {
                $occupancy->consents()->create([
                    'purpose' => Occupancy::AGGREGATE_PURPOSE,
                    'notice_version' => Occupancy::NOTICE_VERSION,
                    'granted_at' => now(),
                    'recorded_by' => $recordedBy,
                ]);
            }

            if ($bed !== null && $occupancy->newQuery()->current()->whereKey($occupancy->id)->exists()) {
                $bed->update(['occupancy_status' => 'occupied']);
            }

            return $occupancy;
        });
    }

    /** Ends a stay and frees the bed. */
    public function end(Occupancy $occupancy): void
    {
        DB::transaction(function () use ($occupancy) {
            $occupancy->update(['ends_on' => today()->subDay()->max($occupancy->starts_on)]);

            if ($occupancy->bed_id !== null) {
                Bed::whereKey($occupancy->bed_id)->update(['occupancy_status' => 'vacant']);
            }
        });
    }

    public function withdrawConsent(Occupancy $occupancy): void
    {
        $occupancy->consents()->whereNull('withdrawn_at')->update(['withdrawn_at' => now()]);
    }
}
