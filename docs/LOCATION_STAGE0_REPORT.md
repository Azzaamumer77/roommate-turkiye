# Location intelligence: Stage 0 verification report

Written 2026-12-18. **Verification only.** Nothing was implemented, no table was created, the 627 MB dataset was not imported, nothing was committed or deployed, and nothing was bought. Only public pages and public data headers were read; the single data file downloaded (İETT stops, 1.5 MB) is in the scratchpad, not the project.

Labels: **VERIFIED** = read on the provider's own page or measured by me. **NOT VERIFIED** = could not be confirmed; stated plainly, nothing guessed.

---

## 1. openrouteservice (ORS): pilot conditions

Source: HeiGIT Terms of Service, Plans and FAQ pages at `account.heigit.org` (JavaScript pages, rendered in a real browser and read in full), plus live checks of the hostname.

| Question | Finding |
|---|---|
| **Current hostname** | **VERIFIED.** `https://api.heigit.org/openrouteservice/v2/...`. An unauthenticated request returns `401 {"error":"Authorization field missing"}`. The old `api.openrouteservice.org` now returns **410 Gone** ("deprecated since 2026-04-28, not available anymore as of 2026-11-24"). The earlier plan's assumption was out of date. |
| Endpoint paths | Directions: `/v2/directions/{profile}` (docs). Walking profile `foot-walking` is **NOT VERIFIED on a page I could read** (the interactive docs are a JS app); confirm in the interactive docs before coding. |
| **Free Standard Plan quotas** | **VERIFIED** (plans page): Directions V2 **2,000/day, 40/min**; Matrix V2 **500/day, 40/min**; Isochrones 500/20; Snap 2,000/100. Plan price 0 €. Per-request limits (hosted-API page, read earlier): foot profiles max distance 6,000 km, Matrix 3,500 elements per request (for example 50 × 50). |
| How quota resets | **VERIFIED** (FAQ): daily limit resets 24 h after the first request, so the window drifts. Minute limit is a sliding 60 s window. Exceeding the daily limit returns **403**, the minute limit **429**. Remaining quota is exposed in `x-ratelimit-remaining` and `x-ratelimit-reset` response headers. |
| Commercial use | **VERIFIED** (FAQ): "Commercial usage of the HeiGIT APIs is allowed under the Standard Plan." HeiGIT offers **no paid plans**. Extra quota only via the Collaborative Plan (humanitarian, academic, governmental, non-profit), which RoomMate does not appear to qualify for. |
| Availability | **VERIFIED**: "does not offer any SLA or make any claims on API availability". The pages themselves carried maintenance notices today. |
| **Result licence** | **VERIFIED** (ToS): "Results obtained from openrouteservice in any context are licensed under **CC-BY-SA 4.0**." (Your understanding was right; an earlier subagent report that said otherwise had only read the server-code licence.) |
| **Required attribution** | **VERIFIED** (ToS): `© openrouteservice by HeiGIT \| Data from OpenStreetMap`, "displayed in the map image itself or elsewhere", wherever the service's results are used. Because OSM data is involved, the OSM credit is also required. |
| **Caching and storing** | **VERIFIED** (FAQ): HeiGIT "encourages re-using results from previous requests"; storing and re-using responses "should not cause any issues"; if a response carries `Cache-Control` headers, follow them; judge when to recalculate. No time limit is stated. |
| **Sending location data** | **VERIFIED** (ToS, Prohibited Conduct): you may not "**Transmit personal data** (apart from the data required by the HeiGIT account management)". HeiGIT "cannot provide any guidance" on whether data is personal data and tells users to consult a legal professional (FAQ). |
| API key | **VERIFIED** (FAQ): one key per person; a public application must not put the key in the client; "Send any request to the HeiGIT API server-side." Key is sent in the `Authorization` header. |
| Terms can change | **VERIFIED**: HeiGIT may change terms "at any time ... effective immediately upon posting". |

### What this means for RoomMate (engineering reading, not legal advice)
1. **Personal data.** We would send only the public-safe grid-square centre and public place coordinates: no listing id, no address, no user data, no IP, no private pin. These are not coordinates of anyone's home. Because HeiGIT will not rule on this and the property is linked to a person's home area, I recommend a brief legal confirmation before any pilot call. The design makes it easy to comply: the request builder takes two coordinate pairs and nothing else.
2. **CC-BY-SA 4.0 on results.** The risk to manage is share-alike on a stored *collection* of results. Mitigations: store only rounded distance and duration, never route geometry; never offer a bulk export or public API of stored routes; show the attribution next to every figure's map or list; keep the data per public square. Whether showing individual figures triggers share-alike is a legal question HeiGIT does not answer; flag for legal review. **Self-hosting later changes this**: results from our own server over OSM data are bound by ODbL only.
3. **Quota fit (better than planned).** One **Matrix** request returns walking distance and duration from one origin to many destinations (limit 3,500 elements per request). One square with about 15 places needs **one** Matrix request, not 15 Directions requests. The Matrix quota is 500/day, so about 500 squares/day (versus about 133 squares/day with Directions). Today there are 56 squares. Matrix parameters (metrics, profile) must be confirmed in the interactive docs. Directions (with a line) stays only for an explicit "show route" on a map.
4. **Operational limits.** 403 on daily quota, 429 on rate: the client must back off, never retry in a loop, and the pages must work without any ORS answer. No SLA, so the queue job approach in the plan stands.
5. **Account.** One account per person: it would be created by the owner of RoomMate, key stored only in server environment, never in the repository, logs or front-end.
6. **Not approved for permanent production** (as you stated). The provider sits behind an interface so it can be replaced by a self-hosted server.

---

## 2. Moovit

Source: Moovit developer pages (read in full by a subagent and by me).

| Item | Finding |
|---|---|
| Web link format | **VERIFIED.** `https://www.moovit.com/?metroId=<METRO_ID>&lang=<LANG_CODE>&to=<DISPLAY ADDRESS>&tll=<LAT_LON>` with `tll` as `lat_lon` joined by an underscore. The page tells you to run a real search and "copy the URL as is". |
| App scheme | **VERIFIED.** `moovit://directions?dest_lat=&dest_lon=&dest_name=&orig_lat=&orig_lon=&orig_name=&date=&partner_id=<YOUR_APP_NAME>` (also `auto_run`). `partner_id` is the app's name, "for tracking purposes". Missing origin falls back to the user's location. Store fallback: `https://moovit.onelink.me/3986059930?pid=Developers&c=YOUR_APP_NAME`. |
| Button wording | **VERIFIED.** Allowed anchor texts: "Directions with Moovit", "Get there with Moovit", "Transit directions with Moovit". |
| **Istanbul `metroId`** | **NOT VERIFIED.** The only id on Moovit's page (121) is an example for a New York address, not Istanbul. Moovit answers automated browsers with HTTP 403, and I did not try to get around that. It must be read by a person: open moovit.com in an ordinary browser, search Istanbul places in "To", copy the generated URL, and read `metroId`. I will not guess it. |
| Moovit Terms of Service | **NOT VERIFIED.** The PDF could not be read and the web version returned an empty page. A person should read them before launch. |
| Implication | Until the id is confirmed, the web link cannot be built for Istanbul. The `moovit://` app scheme needs no `metroId` but needs the app installed (with the onelink fallback). `dest_name`, `dest_lat`, `dest_lon` would be the **public point** of the listing. |

## 3. Otobüsüm Nerede (İETT)

- **VERIFIED:** it is the official İETT app (App Store listing by "İETT İşletmeleri Genel Müdürlüğü"; Android package `com.iett.otobusumnerede` reported). İETT's own site links both store pages.
- **No official deep link, URL scheme, universal link, partner integration or developer documentation was found.** The İETT open-data page URL tried returned 404. Google Play could not be read.
- **Decision proposed:** do **not** build any deep link. Possible safe options: (a) a plain link to the official store pages, Istanbul listings only; (b) ask İETT in writing whether a stop or route link exists; (c) link to İETT's public "Hat/Durak Ara" page (`iett.istanbul`), whose per-stop URLs were not examined.

## 4. Official Istanbul stop data

Licence **VERIFIED** (data.ibb.gov.tr/license): "İstanbul Büyükşehir Belediyesi Açık Veri Lisansı", v1.0. Commercial and non-commercial use, copying, adaptation allowed; **attribution required** (cite the source, link the licence; default sentence: "Atıf 4.0 Uluslararası (CC BY 4.0) kapsamında lisanslanan kamu sektörü bilgilerini içerir."); no warranty ("olduğu gibi"); excludes personal data and trademarks.

| Dataset | Coordinates? | Finding (measured today) |
|---|---|---|
| **İETT GTFS `stops.csv`** (portal updated 21 Apr 2026) | Yes, **but malformed** | 15,390 rows. Latitude and longitude are stored with dots as thousands separators, e.g. `410.191.700.005.564` and `286.843.529.999.755` (the true values are about 41.019 and 28.684). After removing the dots and re-inserting the decimal point after two digits, **15,386 of 15,390 fall inside the Istanbul bounding box**; 4 rows are unusable (spreadsheet corruption such as `4,12E+14`). The repair rule is my inference, validated only by the bounding box; it must be spot-checked against a map. |
| **Metro İstanbul stations** (API `GetStations`) | **Yes, clean** | 248 stations, all with latitude/longitude: lines M1A, M1B, M2, M3, M4, M5, M6, M7, M8, M9, tram T1, T3, T4, T5, funiculars F1 and F4, cable cars TF1 and TF2. The call worked with no key. |
| Marmaray, Metrobüs, ferries (İDO, Şehir Hatları), M11 etc. | Only inside the multi-operator GTFS ("Toplu Ulaşım GTFS Verisi") | **NOT VERIFIED**: file not opened. OSM is the fallback for these. |
| İETT SOAP web service | **NOT VERIFIED** | coordinate fields not checked; GTFS is easier. |

Notes: update frequency is not stated on the portal. Completeness of the 15,390 İETT stops is **NOT VERIFIED**. The Metro API's terms of use (beyond the İBB licence) were not read. Attribution to İBB is required wherever the data is shown.

## 5. OpenStreetMap import and monthly refresh

**VERIFIED** (Geofabrik, osmium and OSMF pages):
- **Source:** `turkey-latest.osm.pbf`, 627 MB, ODbL 1.0, updated **daily** (about 21:00 CET). Daily `.osc.gz` diffs exist. No automated-download rate limit is published (absence is not permission: use one download per refresh, identify the client). **No Istanbul sub-extract exists on Geofabrik**; Istanbul comes from cutting the Türkiye file by bounding box.
- **Tool:** `osmium-tool` (GPL v3). It filters (`osmium tags-filter ... nwr/amenity=pharmacy`), cuts (`osmium extract -b <bbox>`), and exports. Works on Linux, macOS, Windows (conda-forge win-64 package). The manual says plan for about 1 to 2 GB RAM per extract. **No source says PHP can read `.pbf` directly**, so the pipeline is: osmium (filter, cut, export to GeoJSON lines or CSV) then a PHP artisan command reads the small file. The 627 MB file is never loaded by PHP.
- **Refresh:** monthly is sufficient; quarterly would also be acceptable for POIs. A monthly run is: download, filter, cut or keep Türkiye-wide, export, upsert by (source, OSM type + id), soft-remove missing items. The weekly `.osc` diffs are not needed.
- **Tags** (wiki, VERIFIED): metro `railway=station` + `station=subway`; tram `railway=tram_stop` (node only); ferry `amenity=ferry_terminal` (node or area); bus `highway=bus_stop` (node only, usually with `public_transport=platform`); pharmacy `amenity=pharmacy`; hospital `amenity=hospital` (area preferred); mall `shop=mall` (area or node); park `leisure=park` (area); attraction `tourism=attraction`, `historic=*`; pedestrian street `highway=pedestrian` (a way). **BİM, ŞOK and A101 have no wiki-defined brand values**; my coverage test matched BİM by `brand` (2,826 objects) and A101 by `name` (3,442). ŞOK is still unmeasured. Stage 1 must profile real tags from the extract and fix the rule.
- **Geometry:** OSM has only nodes, ways and relations; there is no "area" element. A street is a way (line), a square or park an area (closed way or multipolygon), a building possibly a node or area. We must store element type, id, tags, a representative point (centroid) and bounding box, and keep full line or polygon geometry only for the few curated landmarks that need it.

### Licence consequences (engineering reading, not legal advice)
- **Showing places and distances on pages** is a "Produced Work": needs the credit "OpenStreetMap" (with a link to openstreetmap.org/copyright) visible near the map or list.
- **Storing an OSM-derived places table** is a database use. Systematic extraction of more than 100 features counts as "substantial" under the OSMF guideline, so the stored table is a **derivative database under ODbL**: keep the ODbL notice and attribution in the data's documentation, and do **not** publish it as a bulk download or open API. Internal use is not restricted.
- **Keep OSM-derived data separate from RoomMate's own curated landmark content** (separate table, a `source` field), so the curated collection stays our own work. A short legal review of this separation is advisable.

---

## 6. Landmark curation design (as you decided)

Principles: OSM is the broad source; a **curated** collection decides what is called famous or important; landmarks are of different geometric kinds.

**Kinds** (each handled differently):

| Kind | Examples | Stored geometry | "Distance / walk" is measured to |
|---|---|---|---|
| point | Galata Tower, a mall | one point | the point |
| line (street) | İstiklal Caddesi | a polyline | the nearest walkable access point on the line |
| area (square, park, campus) | Taksim Square | a polygon plus an access point | the polygon edge nearest the public point |
| district (neighbourhood, business district) | Levent | a polygon or centroid + name | shown as "in" or "near" the district, not a walking time to a point |

**Maintainability, following the existing reference-data pattern** (`code`, `name`, per-language `names` JSON, CSV import, `is_active`): a curated file (for example `database/data/landmarks.csv`) imported by an artisan command, with these fields: code, kind, names for tr, en, ar, ur, ru, es, optional OSM id and Wikidata id, anchor point(s), a representative point, the city, category, and curation fields (status, criteria met, source note, reviewed_at, reviewed_by). Additions and corrections are edits to the file (later, an admin screen).

**Labelled "famous" or "important" only when** the entry is `approved` and meets the written criteria. Proposed criteria, to be confirmed by you: at least two of (a) has a Wikipedia article in several languages or a Wikidata item, (b) protected or official heritage or tourism status, (c) major transport or civic hub, (d) widely recognised by residents and visitors as a district or area name, plus an editor's approval. Everything else from OSM is simply "nearby", never "famous".

**Start with Istanbul**; names such as İstiklal Caddesi, Taksim Square, Galata Tower, Levent, major universities, malls and parks are seeds to be reviewed, not a hardcoded list.

---

## 7. What is still open

| Item | Owner | Blocker for |
|---|---|---|
| Istanbul Moovit `metroId` | a person using a normal browser | Moovit web link only |
| Moovit Terms of Service | a person | Moovit links |
| Otobüsüm Nerede: any official link | İETT (ask) or omit | that button only |
| ORS: legal confirmation on "personal data" and CC-BY-SA effect | legal review | the ORS pilot |
| ORS interactive docs: `foot-walking` path and Matrix parameters | engineer, at pilot start | coding the client |
| Free HeiGIT account created by the owner | the owner (key kept server-side) | the pilot |
| ŞOK/BİM/A101 tag rules | measured from the extract in Stage 1 | chain results |
| İETT stop repair rule check; Marmaray/Metrobüs/ferry source | Stage 1 | transit lists |
| Metro İstanbul API terms | a person | using that API (the İBB licence is verified) |
| Landmark criteria sign-off | you | Stage 2 |
| Hosting | deferred | self-hosted routing only |

Nothing here needs a purchase.
