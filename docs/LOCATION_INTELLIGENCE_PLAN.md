# Location intelligence: discovery and implementation plan

Status: **plan only, nothing implemented.** Written 2026-12-18. Stage 0 findings, which correct some statements below (for example the ORS hostname and quotas), are in [LOCATION_STAGE0_REPORT.md](LOCATION_STAGE0_REPORT.md).
Facts marked *(verified)* were read from the provider's own page or measured here. Facts marked *(reported)* came from search snippets or third-party pages and must be re-checked before anything depends on them. Prices are not invented: where a price is unknown it says so.

## 1. Existing architecture (what we build on)

| Area | Finding |
|---|---|
| Private pin | `properties.latitude/longitude/address`, hidden from serialisation, owner and staff only. |
| Public point | `PublicLocation` snaps the pin to the centre of a fixed 0.01° × 0.012° grid square (about 1.1 × 1 km). `properties.public_latitude/longitude` are recomputed on every save by a model hook. Circle radius 800 m; public maps stop at zoom 14. **The grid must not change.** |
| Who reads what | `ListingPresenter::location()` sends only the public point (or the district centre when there is no pin). Search markers, `listing-cards` and university distances use the same public point. |
| Map code | `resources/js/lib/map.ts` (`useMap`, `drawArea`, `publicPoint`): MapLibre and its worker are imported dynamically only when a map is opened. `components/rm/area-map.tsx` shows a "Show map" button on the listing page. `search-map.tsx` and `location-picker.tsx` use the same hook. Provider chosen by `config/maps.php` (dev: OpenFreeMap, no key). |
| Existing links | The listing page already links Google Maps directions and four Google "search nearby" buttons, all built from the public point only. No API or key. |
| Nearby today | `NearbyUniversities`: straight-line, from the public point, rounded to 0.5 km, labelled as such. 144 of 232 universities have coordinates. |
| Data | 81 provinces and 974 districts have coordinates. 887 neighbourhoods have none. 82 of 94 demo properties have a pin, in 56 distinct public squares. |
| Database | MySQL 8.4.9 (supports spatial types and indexes). `properties` has **no index on the public coordinates**. Cache driver and queue are both `database`. `events` has a free `properties` JSON column. |
| Tests | `MapsTest` (public point, no pin or address in public responses, same point everywhere, university distances) and `SecurityTest`. |
| Not present | No geocoding, no places/POI storage, no routing, no Content-Security-Policy `connect-src` (only `frame-ancestors`, `base-uri`, `object-src`, `form-action`). |

Does the module need new tables? **Yes, one is justified**: there is nowhere to keep places. Live provider calls on every page view are not viable (section 3). Everything else reuses the existing cache and queue.

## 2. Nearby places: what data, from where

Recommended source: **OpenStreetMap** (ODbL 1.0, attribution required, share-alike applies to a derived *database*, not to our pages). It is the only source that covers every requested category, is free, and may be stored and indexed locally.

Coverage test, run today against the public Overpass server (discovery only):

| Category | OSM objects in Türkiye | Reading |
|---|---|---|
| BİM | 2,826 | present; completeness unknown |
| A101 | 3,442 | present; completeness unknown |
| ŞOK | not measured (server refused: at capacity) | measure from the extract in Stage 1 |
| Shopping malls | 1,153 | good |
| Subway-type station objects, Istanbul | 166 | present; query not yet refined for Metrobüs/tram/Marmaray |

OSM chain coverage is volunteer-mapped, so it is **partial**. It must be shown as "mapped stores", never as a complete list, and each chain's own store count should be compared before launch. Scraping the chains' store locators is not recommended without reading their terms.

How to ingest (no runtime dependency on a public API):
1. Download the Geofabrik Türkiye extract (`turkey-latest.osm.pbf`, **627 MB**, ODbL) *(verified)* on a schedule (monthly is enough).
2. Filter it offline to the needed tags with `osmium` (an extra tool on the machine that runs imports) and write a small CSV/GeoJSON.
3. `php artisan places:import` upserts into the new `places` table.

Why not Overpass at runtime: the OSM wiki says the main instance is "against the usage policy in pretty much all cases" for commercial apps and websites *(verified)*; and it refused 4 of my 8 small queries as "at capacity". Fine for one-off discovery, unusable in production.

Other sources considered:
- **Wikidata** (CC0, already used for universities): to rank "famous". A curated landmark list is still needed: "İstiklal Caddesi" is a street, not a point of interest. Proposal: a small curated `landmarks` set (100 to 300 entries, hand-checked) marked in `places`.
- **İBB Open Data** (İETT stops, metro line data), licence "Istanbul Metropolitan Municipality Open Data License" *(reported)*. The metro datasets found list station names but showed no coordinate column *(reported)*. Read the licence text and the data dictionary before use. Istanbul only.
- **Overture Maps Places**: permissive licence per its Places guide *(reported, older pages conflict)*, Türkiye coverage not verified. Optional later top-up.
- **Google Places / Mapbox**: paid, with restrictions on storing results and on display. Not recommended; needs your approval and a terms review before any use.

Ranking so the page stays useful, not a list of 80 stops:

| Group | Shown (default) |
|---|---|
| Rail (metro, Marmaray, tram, Metrobüs) | nearest 2 |
| Bus stops | nearest 2 |
| Ferry terminal | nearest 1 |
| BİM / ŞOK / A101 | nearest 1 of each chain |
| Pharmacy, hospital | nearest 1 each |
| Mall, park | nearest 1 each |
| University | existing logic |
| Landmarks / attractions | up to 3, curated first, then Wikidata-notable |

All results are chosen from the **public point**, within a category radius (for example 2 km for shops and stops, 5 km for landmarks).

## 3. Walking distances and routes

Rule: **never show straight-line distance as walking distance.** Without a computed route, show nothing, or a straight-line figure explicitly labelled "straight line" (as universities already are).

| Option | Türkiye | Cost / limits | Verdict |
|---|---|---|---|
| Public OSRM / Valhalla demo servers (FOSSGIS) | yes | fair-use only, "not for production" *(reported)* | development only |
| **openrouteservice hosted API** (foot-walking) | yes (OSM) | free plan reported at 2,000 directions/day and 40/min *(reported; the plans page could not be read)*; foot max distance 6,000 km *(verified)*; attribution required *(reported)*; commercial terms **not confirmed** | good **interim** for a pilot, with caching |
| **Self-hosted Valhalla or OSRM** on the same Türkiye extract | yes | no per-call fee; needs a server and monthly rebuilds. RAM and disk are my estimate (a few GB to serve, more to build); **hosting price unknown** | best for production |
| Mapbox / Google Routes | yes | paid; display and caching restrictions; terms review needed | not without approval |

Accuracy note: a route from the **public point** (the centre of a ~1 km square) cannot be more exact than the square. So durations are shown in **5-minute bands, as "about"** ("about 10 min walk"), measured from the approximate area. This is also the privacy-correct choice.

Volume maths with caching: results depend only on (public square, place), not on the listing, so they are shared by every listing in the square. Today: 56 squares × about 12 places ≈ 700 routes, well inside a free tier once. At national scale (thousands of squares) the free tier is not enough, which is why production should self-host.

## 4. Maps and external navigation

- **Listing map**: keep "Show map" lazy. After opening, add the public-safe marker (the existing circle), nearby-place markers by category (toggle chips), and a list synchronised with the markers. Zoom stays capped at 14.
- **Google Maps** *(verified, no key needed)*: `https://www.google.com/maps/dir/?api=1&destination=<lat,lng>&travelmode=walking` or `transit`; `travelmode` accepts driving, walking, bicycling, two-wheeler, transit; URLs max 2,048 characters. We already use the `dir` form; add `travelmode`.
- **Moovit** *(verified on Moovit's developer pages)*: web `https://moovit.com/?to=<name>&tll=<lat>_<lng>&metroId=<id>&lang=<code>`; app `moovit://directions?dest_lat=&dest_lon=&dest_name=&partner_id=<app name>`. **We do not know Moovit's `metroId` values**; they must be looked up per city from Moovit, not guessed. Until then, use the app scheme, or leave Moovit out for cities without a confirmed id. Moovit's design guidelines apply to buttons and texts.
- **Otobüsüm Nerede** (official İETT app, Istanbul only): **no documented deep link or URL scheme was found.** I will not invent one. Options: link to the app's store pages (App Store id 1600651996, Android package `com.iett.otobusumnerede`, both *(reported)*), or ask İETT. Recommendation: store link on Istanbul listings only, and only after İETT confirms, or omit.
- All external links open in a new tab with `noopener noreferrer`, and contain **only the public point** (destination) and public place coordinates. Never the pin, never a user id.

## 5. Privacy and security (mandatory)

1. Every nearby search and route starts from `public_latitude/longitude` only. The private pin is never an input to any new code. Code will read the public columns through one small class so the rule is testable.
2. Results and caches are keyed by the **public square**, not by listing, user or pin. One user's request cannot expose another user's data, and the cache holds only public information.
3. Provider calls are server-side only, send only public-point and public-place coordinates, no user identifiers, a fixed server User-Agent, and no visitor IP.
4. The nearby endpoint takes a listing id, answers 404 unless `Listing::visible()`, is rate-limited, and returns only place names, categories, coordinates of public places and durations. No listing coordinates other than the already-public point.
5. Analytics: event properties for map use contain only category names or counts, never coordinates (a test will enforce this on the `events` table).
6. Tests to add: no public payload, prop, URL or cache key contains the private pin or address; every external link equals the public point; the district-only case still sends no pin; routes use the cell centre; privacy grid constants unchanged.
7. Browser tile requests already reveal a visitor's IP to the tile provider. Production needs a chosen provider and a privacy-notice line (`docs/MAPS.md`). OpenFreeMap: commercial use allowed, no limits, **no SLA**, attribution required *(verified)*.
8. `PublicLocation` and its constants are not touched.

## 6. Performance

- The primary listing page does **not** wait for any of this: nearby data is loaded after render (Inertia deferred prop or a small JSON endpoint), and the map stays behind its button. Maps are never loaded on other pages.
- Page views read only our database and cache. Provider calls happen in a **queued job** that warms the square's cache (first view of an uncached square, or on publish), never in the request.
- Cache: nearby list per square, long TTL (weeks); routes per (square, place), kept until the next place import; if a provider fails, serve the last good value, hide the section if none, and back off (short timeout, circuit breaker).
- Query: bounding box first, then exact distance, on indexed columns (`places` with a spatial index, and an index on `properties.public_latitude/longitude` if needed). Expected to be a few milliseconds.
- Risks: a large `places` table (Türkiye bus stops, shops), monthly import time, cold squares on first view, route provider limits, MapLibre extra markers on weak phones (cap markers, cluster). Baseline timings from the dashboard stage will be re-measured before and after.

## 7. Proposed database changes (minimum)

- New `places`: id, source, source_id, category, chain (nullable), name, latitude, longitude, point (spatial, SRID 4326), landmark_rank (nullable), tags (JSON, trimmed), updated_at; unique (source, source_id); spatial index; index (category).
- Reuse the existing database `cache` for per-square results at first. If persistence across cache clears matters, add a small `place_routes` table (square key, place_id, mode, metres, seconds, computed_at). Decide at Stage 3.
- Possibly an index on `properties(public_latitude, public_longitude)`.
- No change to listing, property, privacy or user tables.

## 8. Staged plan (each stage ends with your approval)

0. **Verification, no code**: read OSM/ODbL attribution rules, İBB licence text, openrouteservice terms and current quotas, Moovit metro ids for target cities, Otobüsüm Nerede options; confirm where production will be hosted.
1. **Places import + nearby list** (no walking times): `places` table, `places:import`, nearest-by-category using the public point, deferred loading, straight-line labelled as such.
2. **Curated landmarks, chains and ranking**: landmark list, BİM/ŞOK/A101 measured and labelled "mapped stores", transit grouping.
3. **Walking routes**: interim hosted provider behind an interface, queued warming, 5-minute bands, failure handling. Decision point on self-hosting.
4. **Integrated map**: markers, category chips, list-and-map sync, zoom cap kept.
5. **External directions**: Google (`travelmode`), Moovit (confirmed ids), Otobüsüm Nerede (only if confirmed).
6. **Hardening**: privacy tests, performance before/after, provider-outage drill, docs.

Stage 5 is cheap and could move earlier if you want something visible sooner.

## 9. Operational complexity

- Stages 1–2: low-medium. A monthly import and one extra tool (`osmium`).
- Stage 3 interim: low. Stage 3 self-hosted: **medium-high** (a routing server to keep updated, monitored and secured).
- Stages 4–5: low.

## 10. Needs your decision

1. Production hosting (affects self-hosted routing and tile provider).
2. Whether the interim hosted routing provider is acceptable for the pilot (no purchase; free tier, terms to confirm).
3. Moovit and Otobüsüm Nerede scope (confirmed ids only; Istanbul-only app).
4. Who curates the landmark list.
5. Native-language review of all new place and route wording before production.
