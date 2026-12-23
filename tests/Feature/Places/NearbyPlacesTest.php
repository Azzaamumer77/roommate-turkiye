<?php

use App\Domains\Identity\StaffRole;
use App\Domains\Listing\Models\Listing;
use App\Domains\Places\Models\PlaceImport;
use App\Domains\Places\NearbyPlaces;
use App\Domains\Places\PlaceImporter;
use App\Domains\Property\NearbyUniversities;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

// The same distinctive pin as the map tests: its public point is 41.015, 29.082.
const HOME_PIN = ['latitude' => 41.0137913, 'longitude' => 29.0876543];
const PUBLIC_POINT = [41.015, 29.082];

beforeEach(function () {
    Cache::flush();
    $this->seed(RoleSeeder::class);
    $this->publisher = user(['publisher_type' => 'owner']);
    $this->listing = publishedFlat($this->publisher);
    $this->listing->property->fill([...HOME_PIN, 'address' => 'Gizli Sokak 17'])->save();
});

/** A place this many metres north (or east) of the public point. */
function place(int $id, array $tags, int $north = 0, int $east = 0): array
{
    $lat = PUBLIC_POINT[0] + $north / 111320;
    $lon = PUBLIC_POINT[1] + $east / (111320 * cos(deg2rad(PUBLIC_POINT[0])));

    return ['t' => 'n', 'i' => $id, 'la' => round($lat, 7), 'lo' => round($lon, 7), 'g' => $tags];
}

function nearbyData(array $items, array $bbox = [40.5, 28.5, 41.5, 29.5]): PlaceImport
{
    $path = tempnam(sys_get_temp_dir(), 'near');
    file_put_contents($path, json_encode(['meta' => ['source' => 'test.osm.pbf', 'osm_timestamp' => '2026-12-17T00:00:00+00:00', 'bbox' => $bbox]])."\n"
        .implode("\n", array_map(fn ($i) => json_encode($i, JSON_UNESCAPED_UNICODE), $items))."\n");

    return app(PlaceImporter::class)->import($path, 'test');
}

function nearby($test, $listing = null): TestResponse
{
    return $test->getJson('/listings/'.($listing ?? $test->listing)->id.'/nearby');
}

function groupItems(array $payload, string $group): array
{
    return collect($payload['groups'])->firstWhere('group', $group)['items'] ?? [];
}

test('places are grouped, ordered by usefulness and measured from the public point', function () {
    nearbyData([
        place(1, ['shop' => 'supermarket', 'name' => 'A101'], 420),
        place(2, ['shop' => 'supermarket', 'name' => 'BİM'], 300),
        place(3, ['shop' => 'supermarket', 'name' => 'Bakkal Ahmet'], 200),
        place(4, ['railway' => 'station', 'station' => 'subway', 'name' => 'Levent'], 1310),
        place(5, ['highway' => 'bus_stop', 'name' => 'Okul Durağı'], 150),
        place(6, ['amenity' => 'pharmacy', 'name' => 'Merkez Eczanesi'], 480),
        place(7, ['tourism' => 'attraction', 'name' => 'Kule'], 2600),
    ]);

    $payload = nearby($this)->assertOk()->json();

    expect($payload['status'])->toBe('ok')
        ->and(collect($payload['groups'])->pluck('group')->all())->toBe(['attractions', 'transport', 'essentials', 'healthcare'])
        ->and($payload['as_of'])->toBe('2026-12-17');

    // Chains come before other shops, and each shows its nearest store.
    expect(collect(groupItems($payload, 'essentials'))->map(fn ($i) => [$i['category'], $i['name'], $i['distance']])->all())
        ->toBe([['supermarket_bim', 'BİM', 300], ['supermarket_a101', 'A101', 400], ['supermarket', 'Bakkal Ahmet', 200]]);
    expect(groupItems($payload, 'transport')[0])->toMatchArray(['category' => 'metro', 'distance' => 1300, 'primary' => true]);
});

test('distances are straight lines from the public point and never from the private pin', function () {
    // 500 m north of the public point. The pin is about 150 m south of that point.
    nearbyData([place(1, ['railway' => 'tram_stop', 'name' => 'Durak'], 500)]);

    $distance = nearby($this)->json('groups.0.items.0.distance');
    $fromPin = NearbyUniversities::km(HOME_PIN['latitude'], HOME_PIN['longitude'], PUBLIC_POINT[0] + 500 / 111320, PUBLIC_POINT[1]) * 1000;

    expect($distance)->toBe(500)->and(abs($fromPin - 500))->toBeGreaterThan(100);
});

test('distances are rounded and radii are respected', function () {
    nearbyData([
        place(1, ['amenity' => 'cafe', 'name' => 'Yakın Kafe'], 237),
        place(2, ['amenity' => 'cafe', 'name' => 'Uzak Kafe'], 900),   // cafés count within 500 m
        place(3, ['amenity' => 'university', 'name' => 'Üniversite'], 2840),
        place(4, ['amenity' => 'university', 'name' => 'Çok Uzak Üniversite'], 9000), // beyond 5 km
        place(5, ['shop' => 'mall', 'name' => 'AVM'], 40),
    ]);

    $payload = nearby($this)->json();
    $items = collect($payload['groups'])->flatMap(fn ($g) => $g['items']);

    expect($items->pluck('name')->all())->toContain('Yakın Kafe', 'Üniversite', 'AVM')
        ->not->toContain('Uzak Kafe', 'Çok Uzak Üniversite')
        ->and($items->firstWhere('name', 'Yakın Kafe')['distance'])->toBe(250)
        ->and($items->firstWhere('name', 'Üniversite')['distance'])->toBe(2800)
        ->and($items->firstWhere('name', 'AVM')['distance'])->toBe(50);
});

test('only a sensible number of results is shown first and the rest wait behind show more', function () {
    nearbyData(array_map(fn (int $i) => place($i, ['amenity' => 'restaurant', 'name' => "Lokanta $i"], 40 * $i), range(1, 8)));

    $items = groupItems(nearby($this)->json(), 'shopping');

    expect($items)->toHaveCount(5)   // kept for "show more"
        ->and(collect($items)->where('primary', true))->toHaveCount(2)
        ->and(collect($items)->pluck('name')->all())->toBe(['Lokanta 1', 'Lokanta 2', 'Lokanta 3', 'Lokanta 4', 'Lokanta 5']);
});

test('one building mapped twice shows once but two real branches both show', function () {
    nearbyData([
        place(1, ['shop' => 'supermarket', 'name' => 'Migros'], 300),
        place(2, ['shop' => 'supermarket', 'name' => 'Migros'], 310),   // same building, outline and point
        place(3, ['shop' => 'supermarket', 'name' => 'Migros'], 700),   // another branch
    ]);

    expect(collect(groupItems(nearby($this)->json(), 'essentials'))->pluck('distance')->all())->toBe([300, 700]);
});

test('a place without a name keeps its category and names are never invented', function () {
    nearbyData([
        place(1, ['highway' => 'bus_stop'], 100),
        place(2, ['amenity' => 'restaurant'], 50),
        place(3, ['amenity' => 'pharmacy', 'name' => 'Eczane', 'name:en' => 'Pharmacy Test', 'name:ar' => 'صيدلية'], 300),
    ]);

    $payload = nearby($this)->json();
    $stop = groupItems($payload, 'transport')[0];

    expect($stop)->not->toHaveKey('name')->and($stop['category'])->toBe('bus_stop')
        ->and(groupItems($payload, 'shopping'))->toBe([])
        ->and(groupItems($payload, 'healthcare')[0]['names'])->toEqual(['en' => 'Pharmacy Test', 'ar' => 'صيدلية']);
});

test('a covered area with nothing nearby, and an uncovered area, are told apart', function () {
    nearbyData([place(1, ['railway' => 'tram_stop', 'name' => 'Çok Uzak'], 4000)]);   // outside the 1.5 km tram radius
    nearby($this)->assertOk()->assertJson(['status' => 'ok', 'groups' => []]);

    nearbyData([place(1, ['railway' => 'tram_stop', 'name' => 'Durak'], 100)], bbox: [36.0, 26.0, 37.0, 27.0]);
    nearby($this)->assertJson(['status' => 'unavailable', 'groups' => []]);
});

test('without any nearbyData, or without a map position, there is a graceful answer', function () {
    nearby($this)->assertOk()->assertJson(['status' => 'unavailable', 'groups' => []]);

    nearbyData([place(1, ['railway' => 'tram_stop', 'name' => 'Durak'], 100)]);
    $this->listing->property->update(['latitude' => null, 'longitude' => null]);
    nearby($this)->assertJson(['status' => 'no_location', 'groups' => []]);
});

test('results are cached by public grid square, not by listing', function () {
    nearbyData([place(1, ['railway' => 'tram_stop', 'name' => 'Durak'], 100)]);

    $placeQueries = function (callable $run): int {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $run();
        $count = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from `places`'))->count();
        DB::disableQueryLog();

        return $count;
    };

    expect($placeQueries(fn () => nearby($this)))->toBeGreaterThan(0)
        ->and($placeQueries(fn () => nearby($this)))->toBe(0);

    // Another listing whose private pin is elsewhere in the same square shares the answer.
    $other = publishedFlat(user());
    $other->property->fill(['latitude' => 41.0101, 'longitude' => 29.0761])->save();
    expect((float) $other->property->public_latitude)->toBe(PUBLIC_POINT[0])
        ->and($placeQueries(fn () => nearby($this, $other)))->toBe(0);

    // A different square is a different cache entry.
    $far = publishedFlat(user());
    $far->property->fill(['latitude' => 41.2301, 'longitude' => 29.2501])->save();
    expect($placeQueries(fn () => nearby($this, $far)))->toBeGreaterThan(0);

    // No key holds a private coordinate.
    $keys = DB::table('cache')->pluck('key')->implode(' ');
    expect($keys)->not->toContain('41.0137')->not->toContain('29.0876')->not->toContain('41.0101');
});

test('a new dataset starts the cache afresh', function () {
    nearbyData([place(1, ['railway' => 'tram_stop', 'name' => 'Eski Durak'], 100)]);
    expect(groupItems(nearby($this)->json(), 'transport')[0]['name'])->toBe('Eski Durak');

    nearbyData([place(1, ['railway' => 'tram_stop', 'name' => 'Yeni Durak'], 100)]);
    expect(groupItems(nearby($this)->json(), 'transport')[0]['name'])->toBe('Yeni Durak');
});

test('the response never contains a private coordinate, the address or any coordinate at all', function () {
    nearbyData([place(1, ['shop' => 'supermarket', 'name' => 'BİM'], 200), place(2, ['railway' => 'tram_stop', 'name' => 'Zorlu Xq Test'], 300)]);

    $body = nearby($this)->assertOk()->getContent();
    $service = json_encode(app(NearbyPlaces::class)->forProperty($this->listing->property));

    foreach ([$body, $service] as $text) {
        expect($text)->not->toContain('41.013', '29.0876', 'Gizli', 'latitude', 'longitude', 'public_latitude', '41.015', '29.082');
    }

    // The listing page itself does not carry nearby places; they load afterwards.
    $page = $this->get(listingUrl($this->listing))->assertOk()->getContent();
    expect($page)->not->toContain('Zorlu Xq Test')->not->toContain('41.013')->not->toContain('29.0876');
});

test('only people who may see the listing may ask for its nearby places', function () {
    nearbyData([place(1, ['railway' => 'tram_stop', 'name' => 'Durak'], 100)]);

    // A visible listing is public.
    $this->getJson("/listings/{$this->listing->id}/nearby")->assertOk()->assertHeader('Cache-Control', 'max-age=300, private');

    // A draft is not, except for its publisher and staff.
    $draft = Listing::factory()->for($this->listing->property)->create(['publisher_id' => $this->publisher->id]);
    $this->getJson("/listings/{$draft->id}/nearby")->assertNotFound();
    $this->actingAs(user())->getJson("/listings/{$draft->id}/nearby")->assertNotFound();
    $this->actingAs($this->publisher)->getJson("/listings/{$draft->id}/nearby")->assertOk();
    $this->actingAs(staff(StaffRole::Admin))->getJson("/listings/{$draft->id}/nearby")->assertOk();
});
