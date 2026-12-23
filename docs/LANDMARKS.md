# Landmarks and place ranking (Location Intelligence, Stage 2)

Stage 1 imports OpenStreetMap places. Stage 2 adds a **curated landmark layer** and a **documented ranking**, so the listing page leads with places people recognise rather than the nearest random objects. Distances stay "approximate straight-line", measured from the **public-safe location** (the grid square centre), never the private coordinates.

## What the curated list is

`database/landmarks/istanbul.php` says only **what to look for** (names, `like` fragments, `exclude` fragments, tag rules, `title`, optional `wikidata`, tier, kind, group, `within` box, `span`). It holds **no coordinates**. Every entry is verified against real OSM data by the builder; an entry that matches nothing is reported and **not stored**. Nothing is invented.

78 entries; **73 verified and stored** from `turkey-latest.osm.pbf@2026-12-17`.

| Group | Stored | Tiers (1 / 2 / 3) |
|---|---|---|
| attractions (streets, squares, sights, bridges, parks, museums, 5 business districts) | 37 | 14 / 18 / 5 |
| education (universities) | 15 | 6 / 8 / 1 |
| shopping (malls) | 9 | 4 / 4 / 1 |
| transport (hubs, piers) | 12 | 6 / 6 / 0 |

Not found in OSM and therefore **not stored**: Mall of İstanbul, MetroCity, Optimum (no object with a mall tag and that name), Zincirlikuyu (no railway station object), Beşiktaş pier. They are reported by `places:landmarks-build` every run. They can be added when OSM is corrected or the entry rule is changed on review.

### Tier criteria (an editorial judgement, reviewable in the file)
1. **Tier 1**: recognised by almost any visitor or resident of the city (İstiklal, Taksim, Galata Tower, Hagia Sophia, Blue Mosque, the Bosphorus bridges, major state universities, the largest malls, main interchanges).
2. **Tier 2**: well known in its part of the city or to a specific audience (a famous street, a private university, a regional mall).
3. **Tier 3**: locally useful, secondary.

Wikidata is **never** proof of importance. It is used to (a) pin an entry to one object whose Wikidata label was checked (`wikidata` key), (b) provide labels in more languages, (c) a tie-break and a duplicate check.

## Geometry

Each landmark stores `parts` (JSON, vertices in order, used for distance maths) and `shape` (MySQL GEOMETRY SRID 4326 with a SPATIAL index, used to find candidates). A part is a `point`, a `line` (street, bridge, pier) or an `area` (building, park, campus, district boundary), so a landmark is a point, a line, an area or a **complex** (`mixed`; e.g. a campus of several buildings).

**Distance** is to the closest point of the geometry (local equirectangular projection, point-to-segment for lines and polygon edges). When the public-safe point lies inside an area the distance is 0 and the page says "in this area" instead of a number. Squares, streets and districts found only as a single point are **rejected** (`NEEDS_SHAPE`), because a distance to an arbitrary centre misleads. A "district" is the OSM boundary of the neighbourhood of that name.

Relation outer ways are joined into rings, shapes are simplified (Douglas-Peucker 3 m, at most 300 vertices). Stored: 40 area, 21 mixed, 4 line, 8 point; 1.1 KB of parts on average (7 KB at most).

## Ranking method

No invented score. In `NearbyRanking`:

1. **Tier.** A landmark uses its curated tier; an ordinary place uses its category tier (`CATEGORY_TIERS`).
2. **Highlight radius.** A place is highlighted ("primary") only inside `HIGHLIGHT_RADIUS` for its tier: tier 1 = 3,000 m, tier 2 = 1,500 m, tier 3 = 800 m. Landmarks are searched out to `LANDMARK_RADIUS` 5,000 / 3,000 / 1,500 m.
3. **Sort.** Highlighted first, then lower tier number, then distance rounded for display, then OSM-verified, then having a Wikidata id, then name.
4. **Limit.** At most `GROUP_LIMIT` highlighted per section and a per-category `shown` count; the rest sit behind "show more".

**Duplicate prevention.** An ordinary Stage 1 place is dropped when it has the same OSM object as a landmark, the same Wikidata id, or the same name within 300 m of the landmark's shape.

## Listing page

Sections in this order: A famous landmarks and attractions, B public transportation, C shopping and daily essentials, D universities and education, E healthcare, F shopping malls, parks and lifestyle. The server controls order; the page shows a limited number and an expand option. The wording is "approximate straight-line" with **no walking minutes**.

## Languages

Names: OSM `name:xx`, then Wikidata labels (tr, en, ar, ru, es, ur), then the original name. Interface text is in `lang/{tr,en,ur,ar,ru,es}/ui.php` (`nearby.cat_lm_*`, `nearby.inside`, section titles). **The wording is machine-written and needs native-speaker review before production.**

## Caching and invalidation

Result cache key: `nearby:{importId}:{md5(Landmark::version())}:{lat}:{lng}`, one entry per public grid square, with `Cache::lock` against stampedes (Stage 1). `Landmark::version()` is kept forever; the builder calls `touchVersion()`, so rebuilding the curated data refreshes every cached result with no manual flush. No landmark data is queried per request once cached.

## Updating

```
php artisan places:landmarks-extract storage/app/private/osm/turkey-latest.osm.pbf storage/app/private/osm/istanbul-landmarks.ndjson --list=database/landmarks/istanbul.php
php artisan places:landmarks-build  storage/app/private/osm/istanbul-landmarks.ndjson --wikidata
```

Extraction took 713 s for the whole Türkiye file with 68 MB peak memory (3,351 candidates). The build is seconds. `--wikidata` makes one public request per 50 ids and sends only the ids. On a PHP without a CA bundle set `PLACES_CA_BUNDLE`; certificate verification is never disabled.

## Measured on the pilot data (Istanbul)

| Listing | Cold | Warm | Queries | Response |
|---|---|---|---|---|
| Şişli (14) | 604 ms | 10 ms | 19 | 19.0 kB |
| Kadıköy (13) | 521 ms | 10 ms | 38 | 9.7 kB |
| Fatih (15) | 948 ms | 8 ms | 57 | 21.0 kB |

Stage 1 was 290-460 ms cold, 3-5 ms warm. The `landmarks` table is 0.27 MB of data plus 0.03 MB of index and `EXPLAIN` uses `landmarks_shape_spatialindex`. Most of the extra queries are the cache driver (it is the `database` driver) plus one query per category group. A first version spent 14 s per cold request on duplicate checks; it now builds one lookup index per computation.

## Known limitations

- Tiers are editorial and need an owner to review them.
- A district is the OSM neighbourhood boundary of the same name, not an official "business district".
- Five curated entries have no matching OSM object (above).
- Several-Wikidata-id conflicts are logged for Grand Bazaar, Dolmabahçe, Anadolu Fortress and others: the objects merged under one landmark carry different ids; the first object with an id is used.
- Only Istanbul is curated. Other cities need their own file.
