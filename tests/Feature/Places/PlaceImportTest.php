<?php

use App\Domains\Places\Models\Place;
use App\Domains\Places\Models\PlaceImport;
use App\Domains\Places\Osm\OsmExtractor;
use App\Domains\Places\Osm\PbfReader;
use App\Domains\Places\PlaceCategories;
use App\Domains\Places\PlaceImporter;
use Illuminate\Support\Facades\DB;
use Tests\Support\PbfBuilder;

/** A places file as places:extract writes it. */
function placesFile(array $items, ?array $meta = ['source' => 'test.osm.pbf', 'osm_timestamp' => '2026-12-17T00:00:00+00:00', 'bbox' => [40.8, 28.5, 41.3, 29.5]]): string
{
    $lines = $meta === null ? [] : [json_encode(['meta' => $meta])];

    foreach ($items as $item) {
        $lines[] = is_string($item) ? $item : json_encode($item, JSON_UNESCAPED_UNICODE);
    }

    $path = tempnam(sys_get_temp_dir(), 'places');
    file_put_contents($path, implode("\n", $lines)."\n");

    return $path;
}

function osmNode(int $id, array $tags, float $lat = 41.01, float $lon = 29.0, string $type = 'n'): array
{
    return ['t' => $type, 'i' => $id, 'la' => $lat, 'lo' => $lon, 'g' => $tags];
}

test('the category table recognises the chains and the stop types', function (array $tags, ?string $expected) {
    expect(PlaceCategories::classify($tags))->toBe($expected);
})->with([
    'BİM by name' => [['shop' => 'supermarket', 'name' => 'BİM'], 'supermarket_bim'],
    'BİM, other spelling' => [['shop' => 'convenience', 'name' => 'Bim Birleşik Mağazalar'], 'supermarket_bim'],
    'BİM by brand only' => [['shop' => 'supermarket', 'brand' => 'BİM'], 'supermarket_bim'],
    'a different name wins over a conflicting brand' => [['shop' => 'supermarket', 'name' => 'ŞOK', 'brand' => 'A101'], 'supermarket_sok'],
    'an unrelated name is not claimed by a brand' => [['shop' => 'supermarket', 'name' => 'Lider Mini Hal', 'brand' => 'BİM'], 'supermarket'],
    'A101' => [['shop' => 'supermarket', 'name' => 'A101'], 'supermarket_a101'],
    'A 101' => [['shop' => 'supermarket', 'name' => 'A 101 Market'], 'supermarket_a101'],
    'ŞOK' => [['shop' => 'supermarket', 'name' => 'ŞOK Market'], 'supermarket_sok'],
    'a name that only starts like BİM' => [['shop' => 'supermarket', 'name' => 'Bimar Market'], 'supermarket'],
    'other grocery' => [['shop' => 'greengrocer', 'name' => 'Manav Ali'], 'supermarket'],
    'a bakery is not listed' => [['shop' => 'bakery', 'name' => 'Fırın'], null],
    'metro' => [['railway' => 'station', 'station' => 'subway', 'name' => 'Levent'], 'metro'],
    'Metrobüs stop' => [['highway' => 'bus_stop', 'name' => 'Zincirlikuyu Metrobüs'], 'metrobus'],
    'bus stop' => [['highway' => 'bus_stop', 'name' => 'Okul'], 'bus_stop'],
    'tram' => [['railway' => 'tram_stop', 'name' => 'Sultanahmet'], 'tram'],
    'ferry' => [['amenity' => 'ferry_terminal', 'name' => 'Kadıköy'], 'ferry'],
    'train station' => [['railway' => 'station', 'name' => 'Sirkeci'], 'train_station'],
    'university' => [['amenity' => 'university', 'name' => 'Boğaziçi Üniversitesi'], 'university'],
    'mall' => [['shop' => 'mall', 'name' => 'Cevahir'], 'mall'],
    'a museum is an attraction' => [['tourism' => 'museum', 'name' => 'Pera Müzesi'], 'attraction'],
    'a mosque is not listed' => [['amenity' => 'place_of_worship', 'name' => 'Camii'], null],
]);

test('every category belongs to a page group and the groups are the six sections', function () {
    foreach (PlaceCategories::all() as $key => $category) {
        expect(PlaceCategories::GROUPS)->toContain($category['group'])
            ->and($category['keep'])->toBeGreaterThanOrEqual($category['shown'])
            ->and($category['radius'])->toBeGreaterThan(0);
    }

    expect(PlaceCategories::GROUPS)->toHaveCount(6);
});

test('an import keeps nodes, ways and relations, names, brands and the source details', function () {
    $file = placesFile([
        osmNode(1, ['shop' => 'supermarket', 'name' => 'BİM', 'brand' => 'BİM', 'wikidata' => 'Q1234', 'name:en' => 'BIM']),
        osmNode(2, ['shop' => 'mall', 'name' => 'Akasya', 'name:en' => 'Akasya Mall', 'name:ar' => 'أكاسيا'], 41.02, 29.05, 'w'),
        osmNode(3, ['leisure' => 'park', 'name' => 'Yıldız Parkı'], 41.05, 29.01, 'r'),
        osmNode(4, ['highway' => 'bus_stop']),
        osmNode(5, ['amenity' => 'restaurant']),
        osmNode(6, ['amenity' => 'cafe', 'name' => '   ']),
        osmNode(7, ['shop' => 'bakery', 'name' => 'Fırın']),
        ['t' => 'x', 'i' => 8, 'la' => 41.0, 'lo' => 29.0, 'g' => ['amenity' => 'pharmacy']],
        osmNode(9, ['amenity' => 'pharmacy'], 99.0, 29.0),
    ]);

    $import = app(PlaceImporter::class)->import($file, 'test-area');

    expect($import->status)->toBe('active')
        ->and($import->places_count)->toBe(4)
        ->and($import->source_name)->toBe('test.osm.pbf')
        ->and($import->source_timestamp->toDateString())->toBe('2026-12-17')
        ->and($import->finished_at)->not->toBeNull()
        ->and($import->covers(41.0, 29.0))->toBeTrue()
        ->and($import->covers(38.0, 27.0))->toBeFalse();

    $bim = Place::query()->where('osm_id', 1)->firstOrFail();
    expect($bim->category)->toBe('supermarket_bim')->and($bim->name)->toBe('BİM')->and($bim->brand)->toBe('BİM')
        ->and($bim->wikidata)->toBe('Q1234')->and($bim->osm_type)->toBe('n')->and($bim->names)->toBe(['en' => 'BIM']);

    $mall = Place::query()->where('osm_id', 2)->firstOrFail();
    expect($mall->osm_type)->toBe('w')->and($mall->names)->toEqual(['en' => 'Akasya Mall', 'ar' => 'أكاسيا']);
    expect(Place::query()->where('osm_id', 3)->value('osm_type'))->toBe('r');

    // A bus stop without a name is still a bus stop; an unnamed restaurant says nothing.
    expect(Place::query()->where('osm_id', 4)->value('name'))->toBeNull()
        ->and(Place::query()->whereIn('osm_id', [5, 6, 7, 9])->count())->toBe(0);

    // The spatial point is stored latitude first and matches the readable columns.
    $point = DB::selectOne('select ST_Latitude(location) as la, ST_Longitude(location) as lo from places where osm_id = 1');
    expect($point->la)->toBe(41.01)->and($point->lo)->toBe(29.0);
});

test('importing the same data again never duplicates places', function () {
    $items = [osmNode(1, ['shop' => 'supermarket', 'name' => 'A101']), osmNode(1, ['shop' => 'supermarket', 'name' => 'A101']), osmNode(2, ['railway' => 'tram_stop', 'name' => 'Kabataş'])];
    $first = app(PlaceImporter::class)->import(placesFile($items), 'test-area');
    $second = app(PlaceImporter::class)->import(placesFile($items), 'test-area');

    expect($first->places_count)->toBe(2)->and($second->places_count)->toBe(2)
        ->and(PlaceImport::active()->id)->toBe($second->id)
        ->and($first->refresh()->status)->toBe('superseded');

    // Within one dataset a place exists once.
    expect(Place::query()->where('import_id', $second->id)->count())->toBe(2);
});

test('updated places change, removed places disappear, and the last good dataset is kept', function () {
    $first = app(PlaceImporter::class)->import(placesFile([
        osmNode(1, ['shop' => 'supermarket', 'name' => 'Eski Market']),
        osmNode(2, ['amenity' => 'pharmacy', 'name' => 'Kaldırılan Eczane']),
        osmNode(3, ['leisure' => 'park', 'name' => 'Park'], 41.0, 29.0),
    ]), 'test-area');

    $second = app(PlaceImporter::class)->import(placesFile([
        osmNode(1, ['shop' => 'supermarket', 'name' => 'Yeni Market'], 41.011, 29.001),
        osmNode(3, ['leisure' => 'park', 'name' => 'Park'], 41.0, 29.0),
    ]), 'test-area');

    // Visitors read the new dataset only...
    expect(PlaceImport::active()->id)->toBe($second->id)
        ->and(Place::query()->where('import_id', $second->id)->orderBy('osm_id')->pluck('name', 'osm_id')->all())->toBe([1 => 'Yeni Market', 3 => 'Park'])
        ->and(Place::query()->where('import_id', $second->id)->where('osm_id', 1)->value('latitude'))->toBe(41.011);

    // ...while the previous one is still there as a way back.
    expect($first->refresh()->status)->toBe('superseded')
        ->and(Place::query()->where('import_id', $first->id)->count())->toBe(3);

    // A third import keeps one previous dataset and drops the oldest.
    $third = app(PlaceImporter::class)->import(placesFile([osmNode(1, ['shop' => 'supermarket', 'name' => 'Yeni Market']), osmNode(3, ['leisure' => 'park', 'name' => 'Park'])]), 'test-area');
    expect(Place::query()->where('import_id', $first->id)->count())->toBe(0)
        ->and(Place::query()->where('import_id', $second->id)->count())->toBe(2)
        ->and(Place::query()->where('import_id', $third->id)->count())->toBe(2);
});

test('a failed import changes nothing that visitors see', function () {
    $good = app(PlaceImporter::class)->import(placesFile([osmNode(1, ['shop' => 'supermarket', 'name' => 'BİM']), osmNode(2, ['railway' => 'tram_stop', 'name' => 'Kabataş'])]), 'test-area');

    // An unreadable file.
    expect(fn () => app(PlaceImporter::class)->import(placesFile(['broken', 'broken', 'broken', osmNode(5, ['shop' => 'supermarket', 'name' => 'X'])]), 'test-area'))
        ->toThrow(RuntimeException::class, 'unreadable');

    // A file with nothing usable.
    expect(fn () => app(PlaceImporter::class)->import(placesFile([osmNode(1, ['shop' => 'bakery', 'name' => 'Fırın'])]), 'test-area'))
        ->toThrow(RuntimeException::class);

    expect(PlaceImport::active()->id)->toBe($good->id)
        ->and(Place::query()->where('import_id', $good->id)->count())->toBe(2)
        ->and(PlaceImport::query()->where('status', 'failed')->count())->toBe(2)
        ->and(Place::query()->where('import_id', '!=', $good->id)->count())->toBe(0);
});

test('a dataset far smaller than the active one is refused unless forced', function () {
    $items = array_map(fn (int $i) => osmNode($i, ['railway' => 'tram_stop', 'name' => "Durak $i"], 41.0 + $i / 1000), range(1, 10));
    $good = app(PlaceImporter::class)->import(placesFile($items), 'test-area');

    expect(fn () => app(PlaceImporter::class)->import(placesFile([$items[0]]), 'test-area'))
        ->toThrow(RuntimeException::class, 'fewer than half');
    expect(PlaceImport::active()->id)->toBe($good->id);

    $forced = app(PlaceImporter::class)->import(placesFile([$items[0]]), 'test-area', force: true);
    expect(PlaceImport::active()->id)->toBe($forced->id);
});

test('the extractor reads real pbf data: nodes, ways and relations', function () {
    $pbf = (new PbfBuilder(1797465600))
        ->nodes([
            [1, 41.0100, 29.0000, []], [2, 41.0100, 29.0020, []], [3, 41.0120, 29.0020, []], [4, 41.0120, 29.0000, []],
            [5, 41.0200, 29.0100, ['highway' => 'bus_stop', 'name' => 'Çınar', 'ignored' => 'x']],
            [6, 38.4000, 27.1000, ['amenity' => 'pharmacy', 'name' => 'Far Away']],
            [7, 41.0300, 29.0300, []], [8, 41.0300, 29.0320, []], [9, 41.0320, 29.0320, []], [10, 41.0320, 29.0300, []],
            [11, 41.0400, 29.0300, ['amenity' => 'restaurant', 'name' => 'Lokanta']],
        ])
        ->ways([
            [100, ['shop' => 'mall', 'name' => 'Test AVM', 'building' => 'yes'], [1, 2, 3, 4, 1]],
            [101, [], [7, 8, 9]],
            [102, [], [9, 10, 7]],
        ])
        ->relations([
            [200, ['type' => 'multipolygon', 'leisure' => 'park', 'name' => 'Test Parkı'], [[1, 101, 'outer'], [1, 102, 'outer']]],
        ])
        ->write(tempnam(sys_get_temp_dir(), 'pbf'));

    expect((new PbfReader($pbf))->header()['timestamp'])->toBe(1797465600);

    $out = tempnam(sys_get_temp_dir(), 'out');
    $result = (new OsmExtractor)->extract($pbf, $out, [40.9, 28.9, 41.1, 29.1]);
    $lines = array_map(fn ($l) => json_decode($l, true), file($out, FILE_IGNORE_NEW_LINES));
    $meta = array_shift($lines);
    $byId = collect($lines)->keyBy(fn ($l) => $l['t'].$l['i']);

    expect($meta['meta']['osm_timestamp'])->toBe('2026-12-17T00:00:00+00:00')
        ->and($result['written'])->toBe(4)
        ->and($byId->keys()->sort()->values()->all())->toBe(['n11', 'n5', 'r200', 'w100']);

    // A node is kept as it is, and only the tags that matter are kept.
    expect($byId['n5']['g'])->toBe(['highway' => 'bus_stop', 'name' => 'Çınar'])
        ->and($byId['n5']['la'])->toBe(41.02);

    // A way and a relation are placed at the centre of their nodes.
    expect($byId['w100']['la'])->toBe(41.011)->and($byId['w100']['lo'])->toBe(29.001)
        ->and($byId['r200']['la'])->toBe(41.031)->and($byId['r200']['lo'])->toBe(29.031)
        ->and($byId['r200']['g']['name'])->toBe('Test Parkı');

    // And the importer can read what the extractor wrote.
    $import = app(PlaceImporter::class)->import($out, 'pbf-test');
    expect($import->places_count)->toBe(4)
        ->and(Place::query()->where('import_id', $import->id)->orderBy('osm_id')->pluck('category', 'osm_id')->all())
        ->toBe([5 => 'bus_stop', 11 => 'restaurant', 100 => 'mall', 200 => 'park']);
});
