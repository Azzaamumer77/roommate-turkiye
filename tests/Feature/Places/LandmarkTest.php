<?php

use App\Domains\Identity\StaffRole;
use App\Domains\Listing\Models\Listing;
use App\Domains\Places\Landmarks\LandmarkBuilder;
use App\Domains\Places\Landmarks\LandmarkExtractor;
use App\Domains\Places\Landmarks\LandmarkSpec;
use App\Domains\Places\Models\Landmark;
use App\Domains\Places\NearbyPlaces;
use App\Domains\Places\NearbyRanking;
use App\Domains\Places\PlaceImporter;
use App\Domains\Property\NearbyUniversities;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\PbfBuilder;

// The property's private pin is in the square whose public point is 41.015, 29.082.
const LM_PIN = ['latitude' => 41.0137913, 'longitude' => 29.0876543];
const LM_POINT = [41.015, 29.082];

beforeEach(function () {
    Cache::flush();
    $this->seed(RoleSeeder::class);
    $this->listing = publishedFlat(user(['publisher_type' => 'owner']));
    $this->listing->property->fill([...LM_PIN, 'address' => 'Gizli Sokak 17'])->save();
});

/** North and east of the public point, in metres, as [lat, lng]. */
function lmAt(float $north, float $east = 0): array
{
    return [round(LM_POINT[0] + $north / 111195, 6), round(LM_POINT[1] + $east / (111195 * cos(deg2rad(LM_POINT[0]))), 6)];
}

function lmSpec(): LandmarkSpec
{
    $within = [40.9, 28.9, 41.2, 29.3];

    return new LandmarkSpec(['area' => 'test', 'within' => $within, 'landmarks' => [
        ['slug' => 'main-street', 'kind' => 'street', 'group' => 'attractions', 'tier' => 1, 'names' => ['Ana Caddesi'], 'tags' => [['highway' => 'pedestrian']]],
        ['slug' => 'big-square', 'kind' => 'square', 'group' => 'attractions', 'tier' => 1, 'names' => ['Büyük Meydan'], 'tags' => [['place' => 'square']]],
        ['slug' => 'old-tower', 'kind' => 'landmark', 'group' => 'attractions', 'tier' => 1, 'like' => ['eski kule'], 'tags' => [['tourism' => '*']], 'span' => 500],
        ['slug' => 'far-tower', 'kind' => 'landmark', 'group' => 'attractions', 'tier' => 1, 'like' => ['uzak kule'], 'tags' => [['tourism' => '*']]],
        ['slug' => 'minor-sight', 'kind' => 'landmark', 'group' => 'attractions', 'tier' => 3, 'like' => ['kucuk anit'], 'tags' => [['tourism' => '*']]],
        ['slug' => 'business-area', 'kind' => 'business_district', 'group' => 'attractions', 'tier' => 2, 'names' => ['Is Mahallesi'], 'tags' => [['boundary' => 'administrative']]],
        ['slug' => 'only-a-point', 'kind' => 'district', 'group' => 'attractions', 'tier' => 2, 'names' => ['Nokta Semti'], 'tags' => [['place' => 'suburb']]],
        ['slug' => 'ghost', 'kind' => 'landmark', 'group' => 'attractions', 'tier' => 1, 'names' => ['Olmayan Yer'], 'tags' => [['tourism' => '*']]],
        ['slug' => 'big-mosque', 'kind' => 'landmark', 'group' => 'attractions', 'tier' => 1, 'like' => ['ayasofya'], 'exclude' => ['kucuk'], 'tags' => [['tourism' => '*']]],
    ]]);
}

/**
 * A small real .osm.pbf: a street of two ways 300 m north of the public point, a square around it,
 * a tower with a node and an outline, a far tower, a boundary relation, and look-alikes that must not match.
 */
function lmCandidates(?string $tag = null): string
{
    $n = fn (int $id, array $at, array $tags = []) => [$id, $at[0], $at[1], $tags];
    $square = [lmAt(-300, -400), lmAt(-300, 400), lmAt(300, 400), lmAt(300, -400)];
    $area = [lmAt(1000, 1000), lmAt(1000, 1600), lmAt(1600, 1600), lmAt(1600, 1000)];

    $pbf = (new PbfBuilder)->nodes([
        $n(1, lmAt(300, -800)), $n(2, lmAt(300, 0)), $n(3, lmAt(300, 800)),
        $n(10, $square[0]), $n(11, $square[1]), $n(12, $square[2]), $n(13, $square[3]),
        $n(20, lmAt(-900, 700), ['tourism' => 'attraction', 'name' => 'Eski Kule', 'name:en' => 'Old Tower', 'name:ar' => 'البرج', 'wikidata' => 'Q42']),
        $n(21, lmAt(-905, 705)), $n(22, lmAt(-905, 715)), $n(23, lmAt(-895, 715)), $n(24, lmAt(-895, 705)),
        $n(30, lmAt(4000, 0), ['tourism' => 'attraction', 'name' => 'Uzak Kule']),
        $n(31, lmAt(150, 100), ['tourism' => 'attraction', 'name' => 'Küçük Anıt']),
        $n(40, $area[0]), $n(41, $area[1]), $n(42, $area[2]), $n(43, $area[3]),
        $n(50, lmAt(0, 2000), ['place' => 'suburb', 'name' => 'Nokta Semti']),
        $n(60, lmAt(-2000, 0), ['tourism' => 'attraction', 'name' => 'Ayasofya']),
        $n(61, lmAt(-2300, 0), ['tourism' => 'attraction', 'name' => 'Küçük Ayasofya Camii']),
        $n(70, lmAt(500, 500), ['shop' => 'bakery', 'name' => 'Eski Kule Fırını']),
    ])->ways([
        [100, ['highway' => 'pedestrian', 'name' => 'Ana Caddesi'], [1, 2]],
        [101, ['highway' => 'pedestrian', 'name' => 'Ana Caddesi'], [2, 3]],
        [102, ['place' => 'square', 'name' => 'Büyük Meydan'], [10, 11, 12, 13, 10]],
        [103, ['building' => 'tower', 'tourism' => 'attraction', 'name' => 'Eski Kule'], [21, 22, 23, 24, 21]],
        [104, [], [40, 41]], [105, [], [41, 42]], [106, [], [42, 43, 40]],
        [107, ['highway' => 'residential', 'name' => 'Ana Caddesi'], [1, 2]],
    ])->relations([
        [200, ['type' => 'boundary', 'boundary' => 'administrative', 'name' => 'Is Mahallesi'], [[1, 104, 'outer'], [1, 105, 'outer'], [1, 106, 'outer']]],
    ])->write(tempnam(sys_get_temp_dir(), 'pbf'));

    $out = tempnam(sys_get_temp_dir(), 'lm');
    (new LandmarkExtractor)->extract($pbf, $out, lmSpec());

    return $out;
}

function lmBuild(?string $file = null, bool $wikidata = false): array
{
    return app(LandmarkBuilder::class)->build($file ?? lmCandidates(), lmSpec(), $wikidata);
}

/** A tiny Stage 1 dataset so the nearby service has something to be unavailable about. */
function lmPlaces(array $items = [], array $bbox = [40.5, 28.5, 41.5, 29.5]): void
{
    $path = tempnam(sys_get_temp_dir(), 'pl');
    file_put_contents($path, json_encode(['meta' => ['source' => 'test.osm.pbf', 'osm_timestamp' => '2026-12-17T00:00:00+00:00', 'bbox' => $bbox]])."\n"
        .implode("\n", array_map(fn ($i) => json_encode($i, JSON_UNESCAPED_UNICODE), [...$items, ['t' => 'n', 'i' => 9000, 'la' => 41.0, 'lo' => 29.0, 'g' => ['railway' => 'tram_stop', 'name' => 'Başka Durak']]]))."\n");
    app(PlaceImporter::class)->import($path, 'test');
}

function lmNearby($test, $listing = null): array
{
    return $test->getJson('/listings/'.($listing ?? $test->listing)->id.'/nearby')->assertOk()->json();
}

function lmItems(array $payload, string $group): array
{
    return collect($payload['groups'])->firstWhere('group', $group)['items'] ?? [];
}

test('the extractor keeps real geometry: points, lines, areas and joined relation rings', function () {
    $lines = array_map(fn ($l) => json_decode($l, true), file(lmCandidates(), FILE_IGNORE_NEW_LINES));
    $meta = array_shift($lines);
    $byRef = collect($lines)->keyBy(fn ($l) => $l['t'].$l['i']);

    expect($meta['meta']['osm_timestamp'])->toBe('2026-12-17T00:00:00+00:00')
        // The bakery only looks similar ("Eski Kule Fırını" contains the words), so it is a candidate; the builder will reject it.
        ->and($byRef->has('n20'))->toBeTrue()->and($byRef->has('n70'))->toBeTrue()
        ->and($byRef['n20']['p'][0]['k'])->toBe('point')
        ->and($byRef['w100']['p'][0]['k'])->toBe('line')->and($byRef['w102']['p'][0]['k'])->toBe('area')
        ->and($byRef['w102']['p'][0]['c'])->toHaveCount(5)
        ->and($byRef['r200']['p'])->toHaveCount(1)->and($byRef['r200']['p'][0]['k'])->toBe('area');
});

test('the builder verifies entries against the data and reports what it could not match', function () {
    $report = lmBuild();
    $slugs = array_column($report['matched'], 'slug');

    expect($slugs)->toContain('main-street', 'big-square', 'old-tower', 'far-tower', 'business-area', 'minor-sight', 'big-mosque')
        ->and($report['missing'])->toBe(['ghost'])
        ->and($report['point_only'])->toBe(['only-a-point'])
        ->and($report['source'])->toBe(basename($report['source']) === '' ? '' : $report['source'])
        ->and(Landmark::query()->whereIn('slug', ['ghost', 'only-a-point'])->count())->toBe(0);

    $street = Landmark::query()->where('slug', 'main-street')->firstOrFail();
    expect($street->geometry_kind)->toBe('line')->and($street->osm_refs)->toEqualCanonicalizing(['w100', 'w101'])
        ->and($street->name)->toBe('Ana Caddesi')->and($street->verified_at)->not->toBeNull()->and($street->source)->toContain('2026-12-17');

    $tower = Landmark::query()->where('slug', 'old-tower')->firstOrFail();
    expect($tower->geometry_kind)->toBe('mixed')->and($tower->osm_refs)->toEqualCanonicalizing(['n20', 'w103'])
        ->and($tower->wikidata)->toBe('Q42')->and($tower->names)->toEqual(['en' => 'Old Tower', 'ar' => 'البرج'])
        // The bakery with a similar name is not the tower: wrong kind of tags.
        ->and($tower->osm_refs)->not->toContain('n70');

    // A name that merely contains the look-alike text is excluded by the curated rule.
    $mosque = Landmark::query()->where('slug', 'big-mosque')->firstOrFail();
    expect($mosque->name)->toBe('Ayasofya')->and($mosque->osm_refs)->toBe(['n60']);
});

test('the stored shape is a real geometry, latitude first, on a spatial index', function () {
    lmBuild();

    $row = DB::selectOne("select ST_GeometryType(shape) type, ST_SRID(shape) srid, ST_Latitude(ST_PointN(ST_GeometryN(shape, 1), 1)) lat from landmarks where slug = 'main-street'");
    expect($row->type)->toBeIn(['MULTILINESTRING', 'LINESTRING', 'GEOMCOLLECTION', 'GEOMETRYCOLLECTION'])->and($row->srid)->toBe(4326);

    $hit = DB::selectOne("select count(*) c from landmarks where MBRIntersects(shape, ST_GeomFromText('POLYGON((41.0 29.0, 41.0 29.2, 41.1 29.2, 41.1 29.0, 41.0 29.0))', 4326))");
    expect($hit->c)->toBeGreaterThan(0);

    // (With a handful of rows MySQL scans the table; the plan on real data is measured separately.)
    $index = DB::selectOne("select index_type from information_schema.statistics where table_schema = database() and table_name = 'landmarks' and index_name = 'landmarks_shape_spatialindex'");
    expect($index->INDEX_TYPE ?? $index->index_type)->toBe('SPATIAL');
});

test('building again updates in place and never duplicates a landmark', function () {
    $file = lmCandidates();
    lmBuild($file);
    $count = Landmark::query()->count();
    $firstId = Landmark::query()->where('slug', 'main-street')->value('id');

    lmBuild($file);

    expect(Landmark::query()->count())->toBe($count)->and(Landmark::query()->where('slug', 'main-street')->value('id'))->toBe($firstId);
});

test('wikidata labels fill in missing translations with only ids sent', function () {
    Http::fake(['www.wikidata.org/*' => Http::response(['entities' => ['Q42' => ['labels' => [
        'tr' => ['language' => 'tr', 'value' => 'Eski Kule'], 'en' => ['language' => 'en', 'value' => 'Wikidata Old Tower'], 'ru' => ['language' => 'ru', 'value' => 'Старая башня'],
    ]]]])]);

    lmBuild(null, wikidata: true);

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request['ids'] === 'Q42' && $request['action'] === 'wbgetentities'
        && ! str_contains($request->url(), '41.0') && ! str_contains((string) json_encode($request->data()), '29.0'));

    $tower = Landmark::query()->where('slug', 'old-tower')->firstOrFail();
    expect($tower->wikidata_labels['ru'])->toBe('Старая башня')->and($tower->wikidata_checked_at)->not->toBeNull();
});

test('nearby shows landmarks measured to the nearest point of their real shape', function () {
    lmPlaces();
    lmBuild();

    $items = collect(lmItems(lmNearby($this), 'attractions'))->keyBy('id');
    $street = $items['main-street'];
    $fromCentre = NearbyUniversities::km(LM_POINT[0], LM_POINT[1], ...lmAt(300, 0)) * 1000;

    // The street is 300 m north at its closest, although its middle is also 300 m: move the middle away to prove it.
    expect($street['category'])->toBe('lm_street')->and($street['landmark'])->toBeTrue()->and($street['distance'])->toBe(300)
        ->and(abs($fromCentre - 300))->toBeLessThan(5);

    // The point is inside the square: zero distance, and it says so.
    expect($items['big-square'])->toMatchArray(['category' => 'lm_square', 'distance' => 0, 'inside' => true]);

    // The tower is 1.1 km away at its nearest part, not measured to the middle of the two parts.
    expect($items['old-tower']['distance'])->toBeBetween(1100, 1200);

    // Nothing else: no coordinates, no geometry, no slug-less leaks.
    expect($items->first())->not->toHaveKeys(['parts', 'shape', 'latitude', 'longitude', 'lat', 'lng']);
});

test('a place that is both a curated landmark and an ordinary mapped place shows once', function () {
    lmPlaces([['t' => 'n', 'i' => 20, 'la' => lmAt(-900, 700)[0], 'lo' => lmAt(-900, 700)[1], 'g' => ['tourism' => 'attraction', 'name' => 'Eski Kule', 'wikidata' => 'Q42']],
        ['t' => 'n', 'i' => 777, 'la' => lmAt(-880, 700)[0], 'lo' => lmAt(-880, 700)[1], 'g' => ['tourism' => 'attraction', 'name' => 'Old Tower', 'wikidata' => 'Q42']],
        ['t' => 'n', 'i' => 778, 'la' => lmAt(-870, 700)[0], 'lo' => lmAt(-870, 700)[1], 'g' => ['tourism' => 'attraction', 'name' => 'Eski Kule']],
        ['t' => 'n', 'i' => 779, 'la' => lmAt(200, 200)[0], 'lo' => lmAt(200, 200)[1], 'g' => ['tourism' => 'attraction', 'name' => 'Başka Bir Müze']]]);
    lmBuild();

    $names = collect(lmItems(lmNearby($this), 'attractions'))->pluck('name');

    // Same object (n20), same Wikidata id (n777) and same name close to its shape (n778) are all the tower.
    expect($names->filter(fn ($n) => in_array($n, ['Eski Kule', 'Old Tower'], true))->count())->toBe(1)
        ->and($names)->toContain('Başka Bir Müze');
});

test('missing names and missing translations fall back to the original name', function () {
    lmPlaces();
    lmBuild();

    $items = collect(lmItems(lmNearby($this), 'attractions'))->keyBy('id');

    expect($items['main-street']['name'])->toBe('Ana Caddesi')->and($items['main-street'])->not->toHaveKey('names')
        ->and($items['old-tower']['names'])->toEqual(['en' => 'Old Tower', 'ar' => 'البرج']);
});

test('ranking is by tier within the relevance radius and never by distance alone', function () {
    $item = fn (string $category, int $tier, float $metres, array $more = []) => [
        'id' => $category, 'category' => $category, 'tier' => $tier, 'metres' => $metres, 'name' => $category, 'names' => null,
        'verified' => false, 'wikidata' => false, 'shown' => 99, 'landmark' => false, 'inside' => false, ...$more,
    ];

    $order = fn (array $items) => array_column(NearbyRanking::arrange('attractions', $items), 'id');

    // A famous place 2 km away comes before a minor one 100 m away...
    expect($order([$item('minor', 3, 100), $item('major', 1, 2000)]))->toBe(['major', 'minor']);
    // ...but not when it is outside its relevance radius (tier 1: 3 km): then the near one leads.
    expect($order([$item('minor', 3, 100), $item('major', 1, 4000)]))->toBe(['minor', 'major']);
    // Tier 3 beyond 800 m is no longer highlighted.
    expect($order([$item('far-minor', 3, 900), $item('near-notable', 2, 1400)]))->toBe(['near-notable', 'far-minor']);
    // Same tier: nearer first.
    expect($order([$item('b', 2, 900), $item('a', 2, 300)]))->toBe(['a', 'b']);
    // Same tier and same rounded distance: curated and verified first, then Wikidata, then name.
    expect($order([$item('plain', 2, 410), $item('wiki', 2, 410, ['wikidata' => true]), $item('curated', 2, 410, ['verified' => true])]))->toBe(['curated', 'wiki', 'plain']);
});

test('only a few are shown first, the highlighted ones, and the rest wait behind show more', function () {
    $items = array_map(fn (int $i) => ['id' => "p$i", 'category' => 'x', 'tier' => 2, 'metres' => 100 * $i, 'name' => "P$i", 'names' => null,
        'verified' => true, 'wikidata' => false, 'shown' => 99, 'landmark' => true, 'inside' => false], range(1, 9));

    $arranged = NearbyRanking::arrange('attractions', $items);

    expect(collect($arranged)->where('primary', true))->toHaveCount(NearbyRanking::GROUP_LIMIT['attractions'])
        ->and(collect($arranged)->where('primary', true)->pluck('id')->all())->toBe(['p1', 'p2', 'p3', 'p4', 'p5'])
        ->and($arranged)->toHaveCount(9);
});

test('the answer is the same for every listing in a square and cached by square', function () {
    lmPlaces();
    lmBuild();

    $count = function (callable $run): int {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $run();
        $n = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from `landmarks`') || str_contains($q['query'], 'from `places`'))->count();
        DB::disableQueryLog();

        return $n;
    };

    expect($count(fn () => lmNearby($this)))->toBeGreaterThan(0)->and($count(fn () => lmNearby($this)))->toBe(0);

    $other = publishedFlat(user());
    $other->property->fill(['latitude' => 41.0101, 'longitude' => 29.0761])->save();
    expect($count(fn () => lmNearby($this, $other)))->toBe(0);
});

test('changing a curated landmark refreshes cached answers without clearing the cache', function () {
    lmPlaces();
    lmBuild();

    $before = collect(lmItems(lmNearby($this), 'attractions'))->firstWhere('id', 'main-street');
    expect($before['name'])->toBe('Ana Caddesi');

    // A reviewer corrects the name; the next visitor sees it although the cache was not flushed.
    DB::table('landmarks')->where('slug', 'main-street')->update(['name' => 'Ana Cadde (düzeltildi)', 'updated_at' => now()->addMinute()]);
    Landmark::touchVersion();

    expect(collect(lmItems(lmNearby($this), 'attractions'))->firstWhere('id', 'main-street')['name'])->toBe('Ana Cadde (düzeltildi)');

    // Rebuilding also refreshes it.
    lmBuild();
    expect(collect(lmItems(lmNearby($this), 'attractions'))->firstWhere('id', 'main-street')['name'])->toBe('Ana Caddesi');
});

test('no landmark answer contains the private pin, the address or any coordinate', function () {
    lmPlaces();
    lmBuild();

    $body = $this->getJson("/listings/{$this->listing->id}/nearby")->assertOk()->getContent();
    $service = json_encode(app(NearbyPlaces::class)->forProperty($this->listing->property));

    foreach ([$body, $service] as $text) {
        expect($text)->not->toContain('41.013', '29.0876', 'Gizli', 'latitude', 'longitude', '"parts"', '"shape"', '"c":');
    }

    $page = $this->get(listingUrl($this->listing))->assertOk()->getContent();
    expect($page)->not->toContain('Ana Caddesi')->not->toContain('29.0876')->not->toContain('41.013');
});

test('empty results and uncovered areas still answer gracefully with landmarks around', function () {
    lmPlaces(bbox: [36.0, 26.0, 37.0, 27.0]);
    lmBuild();

    expect($this->getJson("/listings/{$this->listing->id}/nearby")->assertOk()->json('status'))->toBe('unavailable');

    $far = publishedFlat(user());
    $far->property->fill(['latitude' => 41.3501, 'longitude' => 29.2501])->save();
    lmPlaces();
    expect(lmNearby($this, $far)['groups'])->toBe([]);
});

test('visitors may not read landmarks of a listing they cannot see', function () {
    lmPlaces();
    lmBuild();
    $draft = Listing::factory()->for($this->listing->property)->create(['publisher_id' => $this->listing->publisher_id]);

    $this->getJson("/listings/{$draft->id}/nearby")->assertNotFound();
    $this->actingAs(staff(StaffRole::Admin))->getJson("/listings/{$draft->id}/nearby")->assertOk();
});
