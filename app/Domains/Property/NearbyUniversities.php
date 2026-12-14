<?php

namespace App\Domains\Property;

use App\Domains\Property\Models\Property;
use App\Domains\Reference\Models\University;

/**
 * Straight-line distances, measured from the public point and never from the
 * private pin: exact distances to several places would give the pin away.
 */
final class NearbyUniversities
{
    private const WITHIN_KM = 15;

    private const NEAREST = 3;

    /**
     * The universities the publisher marked, plus the nearest ones. A distance
     * is null when the home has no pin or the university no known position.
     *
     * @return list<array{name: string, km: float|null}>
     */
    public function of(Property $property): array
    {
        $marked = $property->universities()->get()->keyBy('id');
        $lat = $property->public_latitude;
        $lng = $property->public_longitude;
        $rows = [];

        $enabled = (bool) config('maps.university_distances');
        if (! $enabled) {
            $lat = $lng = null;
        }

        if ($lat !== null && $lng !== null) {
            $nearest = University::query()->active()->whereNotNull('latitude')->whereNotNull('longitude')->get()
                ->map(fn (University $u) => [$u, self::km((float) $lat, (float) $lng, (float) $u->latitude, (float) $u->longitude)])
                ->filter(fn (array $pair) => $pair[1] <= self::WITHIN_KM)
                ->sortBy(fn (array $pair) => $pair[1])
                ->take(self::NEAREST);
            foreach ($nearest as [$university, $km]) {
                $rows[$university->id] = ['name' => $university->label(), 'km' => $this->rounded($km)];
            }
        }

        foreach ($marked as $id => $university) {
            $rows[$id] ??= [
                'name' => $university->label(),
                'km' => $lat !== null && $lng !== null && $university->latitude !== null && $university->longitude !== null
                    ? $this->rounded(self::km((float) $lat, (float) $lng, (float) $university->latitude, (float) $university->longitude))
                    : null,
            ];
        }

        usort($rows, fn (array $a, array $b) => ($a['km'] ?? INF) <=> ($b['km'] ?? INF));

        return $rows;
    }

    /** Great-circle distance in kilometres. */
    public static function km(float $latA, float $lngA, float $latB, float $lngB): float
    {
        $h = sin(deg2rad($latB - $latA) / 2) ** 2
            + cos(deg2rad($latA)) * cos(deg2rad($latB)) * sin(deg2rad($lngB - $lngA) / 2) ** 2;

        return 12742 * asin(sqrt($h));
    }

    /** Half kilometres: the public point is itself only approximate. */
    private function rounded(float $km): float
    {
        return max(0.5, round($km * 2) / 2);
    }
}
