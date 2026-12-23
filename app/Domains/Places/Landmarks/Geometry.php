<?php

namespace App\Domains\Places\Landmarks;

/**
 * Distances from a point to a landmark's real shape.
 *
 * A landmark part is a point, a line (a street, a bridge) or an area (a square,
 * a campus). The distance is to the closest point of the shape, and zero when
 * the point is inside an area, never to a centre. Over the few kilometres of a
 * nearby search the earth is flat enough for a local projection (error well
 * under 1%); the results are rounded to 50 or 100 m anyway.
 *
 * Parts are [ 'k' => 'point'|'line'|'area', 'c' => list<[lat, lng]> ].
 */
final class Geometry
{
    /** Metres per degree of latitude (and of longitude at the equator). */
    public const METRES_PER_DEGREE = 111195.0;

    /**
     * @param  list<array{k: string, c: list<array{float, float}>}>  $parts
     * @return array{metres: float, inside: bool}|null
     */
    public static function nearest(float $lat, float $lng, array $parts): ?array
    {
        $scale = cos(deg2rad($lat)) * self::METRES_PER_DEGREE;
        $best = null;
        $inside = false;

        foreach ($parts as $part) {
            $points = array_map(fn (array $c) => [($c[1] - $lng) * $scale, ($c[0] - $lat) * self::METRES_PER_DEGREE], $part['c']);

            if ($points === []) {
                continue;
            }

            if ($part['k'] === 'area' && count($points) >= 3 && self::contains($points)) {
                $inside = true;
                $best = 0.0;

                continue;
            }

            $distance = count($points) === 1
                ? hypot($points[0][0], $points[0][1])
                : self::toPolyline($points);

            $best = $best === null ? $distance : min($best, $distance);
        }

        return $best === null ? null : ['metres' => $best, 'inside' => $inside];
    }

    /**
     * Shortest distance from the origin to a chain of segments.
     *
     * @param  list<array{float, float}>  $points
     */
    private static function toPolyline(array $points): float
    {
        $best = INF;

        for ($i = 1, $n = count($points); $i < $n; $i++) {
            [$ax, $ay] = $points[$i - 1];
            [$bx, $by] = $points[$i];
            $dx = $bx - $ax;
            $dy = $by - $ay;
            $length = $dx * $dx + $dy * $dy;
            $t = $length > 0 ? max(0.0, min(1.0, -($ax * $dx + $ay * $dy) / $length)) : 0.0;
            $best = min($best, hypot($ax + $t * $dx, $ay + $t * $dy));
        }

        return $best;
    }

    /**
     * Whether the origin is inside a ring (ray casting).
     *
     * @param  list<array{float, float}>  $ring
     */
    private static function contains(array $ring): bool
    {
        $inside = false;

        for ($i = 0, $n = count($ring), $j = $n - 1; $i < $n; $j = $i++) {
            [$xi, $yi] = $ring[$i];
            [$xj, $yj] = $ring[$j];

            if (($yi > 0) !== ($yj > 0) && 0 < ($xj - $xi) * (0 - $yi) / ($yj - $yi) + $xi) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    /**
     * Douglas–Peucker: fewer vertices, shape kept within $tolerance metres.
     *
     * @param  list<array{float, float}>  $points  [lat, lng]
     * @return list<array{float, float}>
     */
    public static function simplify(array $points, float $tolerance): array
    {
        $n = count($points);

        if ($n < 3) {
            return $points;
        }

        $lat0 = $points[0][0];
        $scale = cos(deg2rad($lat0)) * self::METRES_PER_DEGREE;
        $xy = array_map(fn (array $p) => [$p[1] * $scale, $p[0] * self::METRES_PER_DEGREE], $points);
        $keep = array_fill(0, $n, false);
        $keep[0] = $keep[$n - 1] = true;
        $stack = [[0, $n - 1]];

        while ($stack !== []) {
            [$from, $to] = array_pop($stack);
            $worst = -1.0;
            $at = -1;
            [$ax, $ay] = $xy[$from];
            [$bx, $by] = $xy[$to];
            $dx = $bx - $ax;
            $dy = $by - $ay;
            $length = $dx * $dx + $dy * $dy;

            for ($i = $from + 1; $i < $to; $i++) {
                $t = $length > 0 ? max(0.0, min(1.0, (($xy[$i][0] - $ax) * $dx + ($xy[$i][1] - $ay) * $dy) / $length)) : 0.0;
                $d = hypot($xy[$i][0] - ($ax + $t * $dx), $xy[$i][1] - ($ay + $t * $dy));

                if ($d > $worst) {
                    $worst = $d;
                    $at = $i;
                }
            }

            if ($worst > $tolerance && $at !== -1) {
                $keep[$at] = true;
                $stack[] = [$from, $at];
                $stack[] = [$at, $to];
            }
        }

        $out = [];

        foreach ($points as $i => $point) {
            if ($keep[$i]) {
                $out[] = $point;
            }
        }

        return $out;
    }

    /**
     * Joins ways that share end nodes into closed rings. Ways that never close
     * come back as open chains.
     *
     * @param  list<list<int>>  $ways  node ids of each way
     * @return array{rings: list<list<int>>, open: list<list<int>>}
     */
    public static function assemble(array $ways): array
    {
        $ways = array_values(array_filter($ways, fn (array $w) => count($w) >= 2));
        $rings = $open = [];

        while ($ways !== []) {
            $chain = array_shift($ways);

            while ($chain[0] !== $chain[count($chain) - 1]) {
                $joined = false;

                foreach ($ways as $i => $way) {
                    $end = $chain[count($chain) - 1];

                    if ($way[0] === $end) {
                        $chain = [...$chain, ...array_slice($way, 1)];
                    } elseif ($way[count($way) - 1] === $end) {
                        $chain = [...$chain, ...array_slice(array_reverse($way), 1)];
                    } else {
                        continue;
                    }

                    unset($ways[$i]);
                    $joined = true;
                    break;
                }

                if (! $joined) {
                    break;
                }
            }

            if (count($chain) >= 4 && $chain[0] === $chain[count($chain) - 1]) {
                $rings[] = $chain;
            } else {
                $open[] = $chain;
            }

            $ways = array_values($ways);
        }

        return ['rings' => $rings, 'open' => $open];
    }

    /**
     * Well-known text for MySQL (SRID 4326, latitude first), or null when empty.
     *
     * @param  list<array{k: string, c: list<array{float, float}>}>  $parts
     */
    public static function wkt(array $parts): ?string
    {
        $shapes = [];

        foreach ($parts as $part) {
            $text = implode(', ', array_map(fn (array $c) => sprintf('%.6F %.6F', $c[0], $c[1]), $part['c']));

            if ($part['k'] === 'area' && count($part['c']) >= 4) {
                $shapes[] = "POLYGON(($text))";
            } elseif (count($part['c']) >= 2) {
                $shapes[] = "LINESTRING($text)";
            } elseif ($part['c'] !== []) {
                $shapes[] = sprintf('POINT(%.6F %.6F)', $part['c'][0][0], $part['c'][0][1]);
            }
        }

        return match (count($shapes)) {
            0 => null,
            1 => $shapes[0],
            default => 'GEOMETRYCOLLECTION('.implode(', ', $shapes).')',
        };
    }
}
