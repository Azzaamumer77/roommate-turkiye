# Nearby Places (Location Intelligence, Stage 1)

Real OpenStreetMap places near a home, shown on the public listing page.
Straight-line distances only. No routes, no walking minutes, no maps.

## How it works

1. **Extract** (`php artisan places:extract <pbf> <out.ndjson> [--bbox=minLat,minLon,maxLat,maxLon]`)
   Streams the Geofabrik `.osm.pbf` with a pure-PHP reader (osmium is blocked by this PC's
   Application Control policy and was not worked around). Three passes: tagged nodes and the
   ways/relations that match; node lists of relation parts; node positions. Ways and relations
   are placed at the centre of their bounding box. Output is a small NDJSON file of only the
   places we use (no raw OSM data is stored anywhere in the database).
2. **Import** (`php artisan places:import <out.ndjson> --area=<name> [--force]`)
   Each run creates its own dataset (`place_imports`). Rows are batch-inserted with
   upsert on `(import_id, osm_type, osm_id, category)`. The run is validated (rows found,
   under 1% unreadable lines, not below half the size of the active dataset unless `--force`)
   and only then activated, in one transaction. The previous dataset is kept as a rollback,
   older ones are purged. A failed run deletes its own rows and changes nothing visitors see.
3. **Status** (`php artisan places:status`) lists datasets and which is active.
4. **Read** `NearbyPlaces::forProperty()` uses only `public_latitude/longitude`
   (the existing `PublicLocation` grid, unchanged). One spatial (`MBRContains` on a
   SRID 4326 POINT with a SPATIAL index) query per distinct radius, haversine in PHP,
   nearest per category, same-name twins within 40 m merged.
5. **Serve** `GET /listings/{listing}/nearby` (JSON, throttled, same visibility rules as the
   listing page: 404 unless the listing is public or the viewer may see it).
   The page loads it lazily when the section is about to scroll into view, so the listing
   never waits for it and view counting is unaffected.

## Categories

All in `app/Domains/Places/PlaceCategories.php` (one table: group, tag rules, radius,
how many to show first, how many to keep). The React code knows only category keys.
BİM / A101 / ŞOK are recognised by the place **name** (Turkish letter folding); brand or
operator is used only when a place has no name, so a mislabelled shop is shown as a generic
supermarket and not wrongly attributed. Unnamed places are shown only for transport stops.

## Privacy

- Queries start from the public grid centre, never the private pin.
- The response holds no coordinates; the page HTML and Inertia props do not carry nearby data.
- Cache keys are `nearby:{dataset}:{public lat}:{public lng}` (shared by everyone in the
  same grid square) with a lock against duplicate work. TTL `PLACES_CACHE_TTL` (default 7 days);
  activating a new dataset forgets the dataset pointer so old entries are never read again.
- Distances are rounded (50 m under 1 km, 100 m above) and always worded "approximately".

## Wording and licence

"Nearby places mapped in OpenStreetMap. Information may be incomplete or outdated."
with a link to the OpenStreetMap copyright page and the data date. No claim of a complete
list of any chain. OSM data is ODbL; the attribution is shown wherever the data is.
Translations are machine-written and need native review before production
(see `ADMIN_REDESIGN_OPEN_ISSUES.md`).

## Pilot measurements (Istanbul, Geofabrik file dated 2026-12-17)

| Item | Result |
|---|---|
| Source file | `turkey-latest.osm.pbf`, 657 MB, MD5 verified |
| Extract (bbox 40.80,27.95 – 41.60,29.95) | 50,661 places (41,672 nodes, 8,893 ways, 96 relations); peak memory 148 MB; wall clock 36,219 s, but the PC slept during the run, so this is not a usable speed figure |
| Import | 45,928 places in 58–96 s, peak memory 42 MB |
| Database size | `places` 6.5 MB data + 5.0 MB indexes (about 250 bytes per place); `place_imports` negligible |
| Nearby query, cold (3 Istanbul listings) | 290–460 ms, of which 240–340 ms database (14–17 small spatial queries) |
| Nearby query, cached | 3–5 ms |
| Response size | 8.5–13.8 kB JSON (about 2–3 kB gzipped) |
| Index | `EXPLAIN` uses `places_location_spatialindex` (about 127 rows examined per query) |

Rows per category are in the pilot report.

## Operations

- Refresh: download a new extract, `places:extract`, `places:import`. Run during a quiet hour.
- Roll back: the previous dataset is kept as `superseded`; re-activating it is a one-row update.
- Not part of Stage 1: walking routes, maps, Moovit, Google directions, contact or analytics.
