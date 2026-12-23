<?php

use App\Domains\Places\Landmarks\Geometry;
use App\Domains\Places\Landmarks\LandmarkSpec;
use App\Domains\Property\NearbyUniversities;

/** Metres north (or east) of a point, as latitude and longitude. */
function offset(float $lat, float $lng, float $north = 0, float $east = 0): array
{
    return [$lat + $north / 111195, $lng + $east / (111195 * cos(deg2rad($lat)))];
}

test('the distance to a point is the straight line distance', function () {
    $part = ['k' => 'point', 'c' => [offset(41.0, 29.0, 500, 0)]];
    $result = Geometry::nearest(41.0, 29.0, [$part]);

    expect($result['metres'])->toEqualWithDelta(500, 1)->and($result['inside'])->toBeFalse();
    expect($result['metres'])->toEqualWithDelta(NearbyUniversities::km(41.0, 29.0, ...$part['c'][0]) * 1000, 3);
});

test('the distance to a street is to its closest point, not to its middle or its ends', function () {
    // A 4 km street running east to west, 300 m north of the point.
    $street = ['k' => 'line', 'c' => [offset(41.0, 29.0, 300, -2000), offset(41.0, 29.0, 300, 2000)]];

    expect(Geometry::nearest(41.0, 29.0, [$street])['metres'])->toEqualWithDelta(300, 1);

    // Standing far east of the street's end, the nearest point is the end.
    $far = offset(41.0, 29.0, 0, 3000);
    expect(Geometry::nearest($far[0], $far[1], [$street])['metres'])->toEqualWithDelta(hypot(1000, 300), 4);
});

test('an area is zero metres away from inside and measured to its edge from outside', function () {
    // A long square: 4 km by 200 m, its centre 2 km from the point but its edge 100 m away.
    $south = 41.0 - 0.0009;
    $area = ['k' => 'area', 'c' => [
        offset(41.0, 29.0, 100, -2000), offset(41.0, 29.0, 100, 2000), offset(41.0, 29.0, 300, 2000), offset(41.0, 29.0, 300, -2000), offset(41.0, 29.0, 100, -2000),
    ]];

    $outside = Geometry::nearest(41.0, 29.0, [$area]);
    expect($outside['inside'])->toBeFalse()->and($outside['metres'])->toEqualWithDelta(100, 1);

    // The old, misleading way: distance to the middle of the shape.
    [$cLat, $cLng] = offset(41.0, 29.0, 200, 0);
    $inside = Geometry::nearest($cLat, $cLng, [$area]);
    expect($inside['inside'])->toBeTrue()->and($inside['metres'])->toBe(0.0);

    $corner = offset(41.0, 29.0, 200, 1900);
    expect(Geometry::nearest($corner[0], $corner[1], [$area])['inside'])->toBeTrue();
    expect($south)->toBeLessThan(41.0);
});

test('several parts give the nearest of them', function () {
    $parts = [
        ['k' => 'area', 'c' => [offset(41.0, 29.0, 2000, 0), offset(41.0, 29.0, 2000, 100), offset(41.0, 29.0, 2100, 100), offset(41.0, 29.0, 2100, 0), offset(41.0, 29.0, 2000, 0)]],
        ['k' => 'point', 'c' => [offset(41.0, 29.0, 0, 700)]],
    ];

    expect(Geometry::nearest(41.0, 29.0, $parts)['metres'])->toEqualWithDelta(700, 2);
    expect(Geometry::nearest(41.0, 29.0, []))->toBeNull();
});

test('ways that share end nodes are joined into rings, and the rest stay open', function () {
    $joined = Geometry::assemble([[1, 2, 3], [3, 4], [5, 4], [5, 6, 1], [10, 11, 12]]);

    expect($joined['rings'])->toHaveCount(1)->and($joined['rings'][0][0])->toBe($joined['rings'][0][count($joined['rings'][0]) - 1])
        ->and($joined['rings'][0])->toHaveCount(7)
        ->and($joined['open'])->toBe([[10, 11, 12]]);
});

test('simplifying keeps the shape within the tolerance', function () {
    $line = [];

    foreach (range(0, 100) as $i) {
        $line[] = offset(41.0, 29.0, $i % 2 === 0 ? 1 : -1, $i * 10);   // a 1 km line wobbling by 1 m
    }

    $simple = Geometry::simplify($line, 3.0);
    expect(count($simple))->toBeLessThan(5)->and($simple[0])->toBe($line[0])->and(end($simple))->toBe(end($line));

    // A real bend is kept.
    $bent = [offset(41.0, 29.0, 0, 0), offset(41.0, 29.0, 0, 500), offset(41.0, 29.0, 500, 500)];
    expect(Geometry::simplify($bent, 3.0))->toHaveCount(3);
});

test('well-known text puts latitude first and picks the right shape', function () {
    expect(Geometry::wkt([['k' => 'point', 'c' => [[41.03, 28.975]]]]))->toBe('POINT(41.030000 28.975000)')
        ->and(Geometry::wkt([['k' => 'line', 'c' => [[41.0, 29.0], [41.1, 29.1]]]]))->toBe('LINESTRING(41.000000 29.000000, 41.100000 29.100000)')
        ->and(Geometry::wkt([['k' => 'area', 'c' => [[41.0, 29.0], [41.0, 29.1], [41.1, 29.1], [41.0, 29.0]]]]))->toStartWith('POLYGON((41.000000 29.000000')
        ->and(Geometry::wkt([['k' => 'point', 'c' => [[41.0, 29.0]]], ['k' => 'line', 'c' => [[41.0, 29.0], [41.1, 29.1]]]]))->toStartWith('GEOMETRYCOLLECTION(')
        ->and(Geometry::wkt([]))->toBeNull();
});

test('the curated Istanbul list is valid and holds no coordinates', function () {
    $spec = LandmarkSpec::load(dirname(__DIR__, 2).'/database/landmarks/istanbul.php');
    $slugs = array_column($spec->entries(), 'slug');

    expect($slugs)->toBe(array_values(array_unique($slugs)))->and(count($slugs))->toBeGreaterThan(50);

    foreach ($spec->entries() as $entry) {
        expect($entry)->not->toHaveKeys(['lat', 'lng', 'latitude', 'longitude', 'coordinates'])
            ->and($entry['names'] ?? $entry['like'] ?? [])->not->toBe([])
            ->and($entry['tags'])->not->toBe([]);
    }
});
