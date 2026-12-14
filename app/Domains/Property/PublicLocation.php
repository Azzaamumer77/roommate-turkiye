<?php

namespace App\Domains\Property;

/**
 * What the public learns about where a home is: only which square of a fixed
 * grid it is in (about 1.1 by 1 kilometres), shown as that square's centre.
 *
 * Snapping rather than adding random noise means repeated visits or edits inside
 * a square reveal nothing more. Do not change the cell size once homes are
 * public: two different grids could be overlaid to narrow a location down.
 */
final class PublicLocation
{
    public const CELL_LAT = 0.01;

    public const CELL_LNG = 0.012;

    /** A circle of this radius around the centre covers the whole square. */
    public const RADIUS_METRES = 800;

    /** @return array{float, float} */
    public static function of(float $latitude, float $longitude): array
    {
        $snap = fn (float $value, float $cell) => round((floor($value / $cell) + 0.5) * $cell, 7);

        return [$snap($latitude, self::CELL_LAT), $snap($longitude, self::CELL_LNG)];
    }
}
