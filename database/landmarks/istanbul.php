<?php

/*
 * RoomMate's curated landmarks for Istanbul.
 *
 * This file says WHAT to look for, never WHERE it is: every entry is matched
 * against the real OpenStreetMap data by `places:landmarks-build`, which keeps
 * the real name, translations, Wikidata id and geometry. An entry that cannot be
 * matched is reported and simply not shown. Nothing here is a coordinate.
 *
 * Fields
 *   slug     stable id (also the cache and review key)
 *   kind     landmark | street | square | district | business_district | university | mall | hub | bridge
 *   group    the page section (attractions, transport, essentials, education, healthcare, shopping)
 *   tier     1 major, 2 notable, 3 locally known: an editorial judgement, see docs/LANDMARKS.md
 *   names    exact names (any language, folded: case, Turkish letters and punctuation are ignored)
 *   like     folded text that must appear in a name
 *   exclude  folded text that rules a name out
 *   title    the landmark's own name; the object named exactly so leads, and campuses or faculties only add parts
 *   wikidata (added after the entry) pins it to one object whose Wikidata label was checked
 *   tags     OSM tag rules: any rule may match, within a rule every tag must (value '*' = any)
 *   within   [min lat, min lon, max lat, max lon] where the place may be (default: all of Istanbul)
 *   span     metres: parts further than this from the main one are other places of the same name
 *   note     why it is here
 */

$roads = ['pedestrian', 'living_street', 'residential', 'tertiary', 'secondary', 'primary', 'service', 'unclassified', 'trunk', 'footway'];
$sight = [['tourism' => '*'], ['historic' => '*'], ['building' => '*'], ['amenity' => ['place_of_worship', 'marketplace', 'museum']], ['man_made' => '*'], ['leisure' => '*']];
$bridge = [['man_made' => 'bridge'], ['bridge' => '*'], ['tourism' => '*'], ['historic' => '*']];
$park = [['leisure' => ['park', 'garden', 'nature_reserve']], ['tourism' => '*'], ['historic' => '*']];
$square = [['place' => 'square'], ['highway' => $roads], ['highway' => $roads, 'area' => 'yes']];
$district = [['boundary' => 'administrative'], ['place' => ['suburb', 'neighbourhood', 'quarter']]];
$station = [['railway' => ['station', 'halt']], ['public_transport' => 'station'], ['station' => ['subway', 'train', 'light_rail']]];
$pier = [['amenity' => 'ferry_terminal'], ['public_transport' => 'station', 'ferry' => 'yes']];
$mall = [['shop' => 'mall'], ['building' => 'retail'], ['amenity' => 'marketplace']];
$university = [['amenity' => ['university', 'college']], ['building' => 'university']];

/** @return array<string, mixed> */
$entry = fn (string $slug, string $kind, string $group, int $tier, array $match, array $rules, string $note = '', ?array $within = null, ?int $span = null) => array_filter([
    'slug' => $slug, 'kind' => $kind, 'group' => $group, 'tier' => $tier,
    'names' => $match['names'] ?? [], 'like' => $match['like'] ?? [], 'exclude' => $match['exclude'] ?? [], 'title' => $match['title'] ?? null,
    'tags' => $rules, 'within' => $within, 'span' => $span, 'note' => $note,
], fn ($v) => $v !== null && $v !== []);

$beyoglu = [41.020, 28.965, 41.048, 28.998];
$fatih = [41.000, 28.950, 41.028, 28.995];

return [
    'area' => 'istanbul',
    'within' => [40.80, 27.95, 41.60, 29.95],
    'landmarks' => [
        // Famous streets, squares and sights.
        $entry('istiklal-street', 'street', 'attractions', 1, ['names' => ['İstiklal Caddesi', 'Istiklal Caddesi', 'İstiklal Cd.', 'Istiklal Avenue', 'Istiklal Street']], [['highway' => $roads]], 'The best-known pedestrian street of Istanbul', $beyoglu, 4000),
        $entry('taksim-square', 'square', 'attractions', 1, ['names' => ['Taksim Meydanı', 'Taksim Square', 'Taksim Cumhuriyet Meydanı']], $square, 'Central square at the top of İstiklal Caddesi', $beyoglu, 600),
        $entry('galata-tower', 'landmark', 'attractions', 1, ['like' => ['galata kulesi', 'galata tower']], $sight, 'Medieval stone tower and viewpoint', $beyoglu, 300),
        $entry('galata-bridge', 'bridge', 'attractions', 2, ['like' => ['galata koprusu', 'galata bridge']], $bridge, 'Bridge over the Golden Horn', null, 1500),
        $entry('sultanahmet-square', 'square', 'attractions', 1, ['like' => ['sultanahmet meydani', 'sultan ahmet meydani', 'sultanahmet square']], $square, 'Historic centre between Hagia Sophia and the Blue Mosque', $fatih, 600),
        $entry('blue-mosque', 'landmark', 'attractions', 1, ['like' => ['sultanahmet camii', 'sultan ahmet camii'], 'exclude' => ['hunkar', 'turbe', 'medrese', 'otel', 'hotel', 'apart', 'meydan', 'sokak'], 'title' => 'Sultanahmet Camii'], $sight, 'The Blue Mosque (Wikidata Q80541 is Sultan Ahmed Mosque)', $fatih, 400) + ['wikidata' => 'Q80541'],
        $entry('hagia-sophia', 'landmark', 'attractions', 1, ['like' => ['ayasofya', 'hagia sophia'], 'exclude' => ['kucuk', 'little', 'sokak', 'cadde', 'durak', 'tramvay', 'hamam', 'otel', 'hotel'], 'title' => 'Ayasofya'], $sight, 'Hagia Sophia (Wikidata Q12506)', $fatih, 400) + ['wikidata' => 'Q12506'],
        $entry('topkapi-palace', 'landmark', 'attractions', 1, ['like' => ['topkapi sarayi', 'topkapi palace']], $sight, 'Ottoman palace museum', $fatih, 900),
        $entry('basilica-cistern', 'landmark', 'attractions', 1, ['like' => ['yerebatan sarnic', 'basilica cistern'], 'title' => 'Yerebatan Sarnıcı'], $sight, 'Byzantine underground cistern (Wikidata Q216511)', $fatih, 300) + ['wikidata' => 'Q216511'],
        $entry('grand-bazaar', 'landmark', 'attractions', 1, ['like' => ['kapalicarsi', 'kapali carsi', 'grand bazaar']], $sight, 'Covered market', $fatih, 600),
        $entry('spice-bazaar', 'landmark', 'attractions', 2, ['like' => ['misir carsisi', 'misir carsi', 'spice bazaar']], $sight, 'Egyptian Bazaar at Eminönü', $fatih, 300),
        $entry('suleymaniye-mosque', 'landmark', 'attractions', 1, ['like' => ['suleymaniye camii', 'suleymaniye mosque']], $sight, 'Imperial mosque complex', $fatih, 600),
        $entry('dolmabahce-palace', 'landmark', 'attractions', 1, ['like' => ['dolmabahce sarayi', 'dolmabahce palace'], 'exclude' => ['camii', 'cami', 'mosque', 'cadde']], $sight, 'Bosphorus palace', [41.030, 28.985, 41.050, 29.020], 700),
        $entry('maiden-tower', 'landmark', 'attractions', 1, ['like' => ['kiz kulesi', 'maiden s tower', 'maiden tower']], $sight, 'Tower on the Bosphorus at Üsküdar', [41.015, 29.000, 41.030, 29.030], 300),
        $entry('bosphorus-bridge', 'bridge', 'attractions', 1, ['like' => ['15 temmuz sehitler kopru', 'bogazici kopru', 'bosphorus bridge']], $bridge, 'First Bosphorus bridge', null, 3000),
        $entry('fsm-bridge', 'bridge', 'attractions', 1, ['like' => ['fatih sultan mehmet kopru', 'fatih sultan mehmet bridge']], $bridge, 'Second Bosphorus bridge', null, 3000),
        $entry('rumeli-fortress', 'landmark', 'attractions', 2, ['like' => ['rumeli hisari', 'rumelihisari', 'rumeli fortress'], 'exclude' => ['iskele', 'durak', 'cadde', 'sokak', 'mahalle']], $sight, 'Medieval fortress on the Bosphorus', null, 600),
        $entry('anadolu-fortress', 'landmark', 'attractions', 3, ['like' => ['anadolu hisari', 'anadoluhisari'], 'exclude' => ['iskele', 'durak', 'cadde', 'sokak', 'mahalle']], $sight, 'Fortress on the Asian shore', null, 600),
        $entry('beylerbeyi-palace', 'landmark', 'attractions', 2, ['like' => ['beylerbeyi sarayi', 'beylerbeyi palace']], $sight, 'Bosphorus palace', null, 600),
        $entry('ortakoy-mosque', 'landmark', 'attractions', 2, ['like' => ['ortakoy camii', 'buyuk mecidiye', 'ortakoy mosque']], $sight, 'Mosque by the Bosphorus at Ortaköy', null, 300),
        $entry('eminonu-square', 'square', 'attractions', 2, ['names' => ['Eminönü Meydanı']], $square, 'Square at the Galata Bridge', $fatih, 600),
        $entry('besiktas-square', 'square', 'attractions', 2, ['names' => ['Beşiktaş Meydanı']], $square, 'Main square of Beşiktaş', [41.035, 28.990, 41.050, 29.020], 600),
        $entry('bagdat-street', 'street', 'attractions', 2, ['names' => ['Bağdat Caddesi', 'Bagdat Caddesi']], [['highway' => $roads]], 'Long shopping avenue on the Asian side', [40.945, 29.020, 40.990, 29.120], 9000),
        $entry('camlica-mosque', 'landmark', 'attractions', 2, ['like' => ['buyuk camlica camii', 'camlica camii']], $sight, 'Large hilltop mosque', null, 600),
        $entry('emirgan-park', 'landmark', 'attractions', 2, ['like' => ['emirgan koru', 'emirgan park']], $park, 'Park famous for its tulips', null, 1200),
        $entry('yildiz-park', 'landmark', 'attractions', 2, ['like' => ['yildiz parki', 'yildiz park']], $park, 'Historic park in Beşiktaş', null, 1200),
        $entry('gulhane-park', 'landmark', 'attractions', 2, ['like' => ['gulhane parki', 'gulhane park']], $park, 'Historic park beside Topkapı Palace', $fatih, 800),
        $entry('gezi-park', 'landmark', 'attractions', 2, ['like' => ['gezi parki', 'taksim gezi']], $park, 'Park beside Taksim Square', $beyoglu, 500),
        $entry('archaeology-museums', 'landmark', 'attractions', 2, ['like' => ['arkeoloji muzeleri', 'archaeology museum']], $sight, 'Major museum complex', $fatih, 500),
        $entry('istanbul-modern', 'landmark', 'attractions', 2, ['like' => ['istanbul modern']], $sight, 'Modern art museum', $beyoglu, 400),
        $entry('pera-museum', 'landmark', 'attractions', 3, ['like' => ['pera muzesi', 'pera museum']], $sight, 'Museum in Beyoğlu', $beyoglu, 300),
        $entry('miniaturk', 'landmark', 'attractions', 3, ['like' => ['miniaturk']], $sight, 'Miniature park', null, 800),

        // Business districts: matched to the neighbourhood boundary of the same name.
        $entry('levent', 'business_district', 'attractions', 2, ['names' => ['Levent Mahallesi', 'Levent']], $district, 'Business district; shape is the Levent neighbourhood'),
        $entry('maslak', 'business_district', 'attractions', 2, ['names' => ['Maslak Mahallesi', 'Maslak']], $district, 'Business district; shape is the Maslak neighbourhood'),
        $entry('mecidiyekoy', 'business_district', 'attractions', 2, ['names' => ['Mecidiyeköy Mahallesi', 'Mecidiyeköy']], $district, 'Business and transport district'),
        $entry('kozyatagi', 'business_district', 'attractions', 3, ['names' => ['Kozyatağı Mahallesi', 'Kozyatağı']], $district, 'Business district on the Asian side'),
        $entry('etiler', 'business_district', 'attractions', 3, ['names' => ['Etiler Mahallesi', 'Etiler']], $district, 'Upmarket business and shopping district'),

        // Universities.
        $entry('istanbul-university', 'university', 'education', 1, ['like' => ['istanbul universitesi', 'istanbul university'], 'title' => 'İstanbul Üniversitesi'], $university, 'Campuses are kept together; the nearest counts', null, 30000),
        $entry('bogazici-university', 'university', 'education', 1, ['like' => ['bogazici universitesi', 'bogazici university'], 'title' => 'Boğaziçi Üniversitesi'], $university, '', null, 30000),
        $entry('itu', 'university', 'education', 1, ['like' => ['istanbul teknik universitesi', 'istanbul technical university'], 'title' => 'İstanbul Teknik Üniversitesi'], $university, '', null, 30000),
        $entry('yildiz-technical-university', 'university', 'education', 2, ['like' => ['yildiz teknik universitesi', 'yildiz technical university'], 'title' => 'Yıldız Teknik Üniversitesi'], $university, '', null, 30000),
        $entry('marmara-university', 'university', 'education', 1, ['like' => ['marmara universitesi', 'marmara university'], 'title' => 'Marmara Üniversitesi'], $university, '', null, 30000),
        $entry('koc-university', 'university', 'education', 1, ['like' => ['koc universitesi', 'koc university'], 'title' => 'Koç Üniversitesi'], $university, '', null, 30000),
        $entry('sabanci-university', 'university', 'education', 1, ['like' => ['sabanci universitesi', 'sabanci university'], 'title' => 'Sabancı Üniversitesi'], $university, '', null, 30000),
        $entry('bilgi-university', 'university', 'education', 2, ['like' => ['istanbul bilgi universitesi', 'bilgi university'], 'title' => 'İstanbul Bilgi Üniversitesi'], $university, '', null, 30000),
        $entry('kadir-has-university', 'university', 'education', 2, ['like' => ['kadir has universitesi', 'kadir has university'], 'title' => 'Kadir Has Üniversitesi'], $university, '', null, 30000),
        $entry('ozyegin-university', 'university', 'education', 2, ['like' => ['ozyegin universitesi', 'ozyegin university'], 'title' => 'Özyeğin Üniversitesi'], $university, '', null, 30000),
        $entry('bahcesehir-university', 'university', 'education', 2, ['like' => ['bahcesehir universitesi', 'bahcesehir university'], 'title' => 'Bahçeşehir Üniversitesi'], $university, '', null, 30000),
        $entry('medipol-university', 'university', 'education', 2, ['like' => ['medipol universitesi', 'medipol university'], 'title' => 'İstanbul Medipol Üniversitesi'], $university, '', null, 30000),
        $entry('galatasaray-university', 'university', 'education', 2, ['like' => ['galatasaray universitesi', 'galatasaray university'], 'title' => 'Galatasaray Üniversitesi'], $university, '', null, 30000),
        $entry('msgsu', 'university', 'education', 2, ['like' => ['mimar sinan guzel sanatlar', 'mimar sinan fine arts'], 'title' => 'Mimar Sinan Güzel Sanatlar Üniversitesi'], $university, '', null, 30000),
        $entry('okan-university', 'university', 'education', 3, ['like' => ['okan universitesi', 'okan university'], 'title' => 'Okan Üniversitesi'], $university, '', null, 30000),

        // Major shopping centres.
        $entry('zorlu-center', 'mall', 'shopping', 1, ['like' => ['zorlu center']], $mall, '', null, 400),
        $entry('cevahir', 'mall', 'shopping', 1, ['like' => ['cevahir']], $mall, '', null, 400),
        $entry('kanyon', 'mall', 'shopping', 1, ['like' => ['kanyon']], $mall, '', null, 400),
        $entry('istinye-park', 'mall', 'shopping', 1, ['like' => ['istinye park']], $mall, '', null, 400),
        $entry('mall-of-istanbul', 'mall', 'shopping', 1, ['like' => ['mall of istanbul']], $mall, '', null, 400),
        $entry('metrocity', 'mall', 'shopping', 2, ['like' => ['metrocity']], $mall, '', null, 400),
        $entry('akasya', 'mall', 'shopping', 2, ['like' => ['akasya']], $mall, '', null, 400),
        $entry('forum-istanbul', 'mall', 'shopping', 2, ['like' => ['forum istanbul']], $mall, '', null, 400),
        $entry('marmara-forum', 'mall', 'shopping', 2, ['like' => ['marmara forum']], $mall, '', null, 400),
        $entry('akmerkez', 'mall', 'shopping', 2, ['like' => ['akmerkez']], $mall, '', null, 400),
        $entry('capitol', 'mall', 'shopping', 3, ['like' => ['capitol']], $mall, '', null, 400),
        $entry('optimum', 'mall', 'shopping', 3, ['names' => ['Optimum Outlet', 'Optimum AVM']], $mall, '', null, 400),

        // Transport hubs.
        $entry('yenikapi', 'hub', 'transport', 1, ['like' => ['yenikapi'], 'exclude' => ['sokak', 'cadde', 'durak']], $station, 'Metro, Marmaray and ferry interchange', null, 800),
        $entry('taksim-metro', 'hub', 'transport', 1, ['names' => ['Taksim', 'Taksim Metro', 'Taksim İstasyonu']], $station, 'Metro and funicular interchange', $beyoglu, 800),
        $entry('mecidiyekoy-hub', 'hub', 'transport', 1, ['like' => ['mecidiyekoy'], 'exclude' => ['sokak', 'cadde', 'mahalle']], $station, 'Metro and Metrobüs interchange', null, 800),
        $entry('zincirlikuyu', 'hub', 'transport', 1, ['like' => ['zincirlikuyu'], 'exclude' => ['sokak', 'cadde', 'mezarlik']], $station, 'Metrobüs hub', null, 800),
        $entry('sirkeci', 'hub', 'transport', 1, ['like' => ['sirkeci']], $station, 'Historic rail terminus and tram stop', $fatih, 800),
        $entry('haydarpasa', 'hub', 'transport', 2, ['like' => ['haydarpasa gari', 'haydarpasa tren', 'haydarpasa station']], $station, 'Historic rail terminus', null, 800),
        $entry('uskudar-hub', 'hub', 'transport', 1, ['names' => ['Üsküdar', 'Üsküdar Metro', 'Üsküdar İstasyonu']], $station, 'Metro and Marmaray interchange', null, 800),
        $entry('kadikoy-hub', 'hub', 'transport', 1, ['names' => ['Kadıköy', 'Kadıköy Metro', 'Kadıköy İstasyonu']], $station, 'Metro and ferry hub on the Asian side', null, 800),
        $entry('levent-metro', 'hub', 'transport', 2, ['names' => ['Levent', 'Levent Metro', 'Levent İstasyonu']], $station, 'Metro station in the business district', null, 800),
        $entry('kabatas', 'hub', 'transport', 2, ['like' => ['kabatas']], [...$station, ...$pier], 'Tram, funicular and ferry interchange', null, 800),
        $entry('eminonu', 'hub', 'transport', 2, ['like' => ['eminonu']], [...$station, ...$pier], 'Tram and ferry interchange', $fatih, 800),
        $entry('kadikoy-pier', 'hub', 'transport', 2, ['like' => ['kadikoy iskele', 'kadikoy vapur']], $pier, 'Main ferry pier of the Asian side', null, 800),
        $entry('uskudar-pier', 'hub', 'transport', 2, ['like' => ['uskudar iskele', 'uskudar vapur']], $pier, '', null, 800),
        $entry('besiktas-pier', 'hub', 'transport', 2, ['like' => ['besiktas iskele', 'besiktas vapur']], $pier, '', null, 800),
    ],
];
