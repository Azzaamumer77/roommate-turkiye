# Performance audit and plan (2026-12-16)

Status: stages 1 to 5 were implemented on 2026-12-16; see "Results" at the end. The findings below describe the state before the changes.

## Method

- QA database, on this computer (about 3 GB RAM free of 16 GB).
- "Now" is the running server: `php -S`, no OPcache.
- "Trial" is a temporary second server on port 8013, identical except OPcache was
  enabled by command-line flags. It was stopped afterwards.
- Server time: median of 5 sequential curl requests. Browser: headless Chrome,
  1366x768, one run each, so treat single figures as approximate.
- Queries and payloads: in-process requests, each rolled back.
- The curl and browser runs wrote page-view events and sessions to the QA database.

## Baseline

Server response time (TTFB, ms):

| Page | Now | Trial |
|---|---|---|
| Home | 2289 | 199 |
| Search | 863 | 256 |
| Listing detail | 887 | 230 |
| Login / Register | 690 / 647 | 132 / 112 |
| Publisher dashboard / listings / inbox / notifications | 753 / 789 / 851 / 737 | 170 / 193 / 151 / 155 |
| Admin home / listings / users | 743 / 821 / 785 | 228 / 229 / 200 |

Click to page shown in Chrome (ms):

| Navigation | Now | Trial |
|---|---|---|
| Home to Search | 2771 | 494 |
| Search to Listing | 2477 | 481 |
| Listing to Home | 2402 | 646 |
| Home to Login | 2150 | 982 |
| Dashboard to My listings | 2430 | 748 |
| To Inbox | 4228 | 802 |
| To Notifications | 3014 | 894 |
| To Dashboard | 2284 | 565 |

First visit, empty browser cache: Home 2.8 s now, 32 requests, 1.39 MB. Search
1.6 s now, 27 requests, 1.03 MB, and 0.7 s in the trial. The trial Home first
visit (3.7 s) was that server's very first request, which fills OPcache, so it is
not comparable.

Queries (app time without OPcache, in process):

| Page | Queries | Duplicates | DB ms | Inertia JSON KB | of which translations KB |
|---|---|---|---|---|---|
| Home | 18 | 0 | 22 | 50 | 41 |
| Search | 20 | 1 | 26 | 66 | 41 |
| Listing | 23 | 0 | 36 | 43 | 41 |
| Publisher dashboard | 14 | 0 | 27 | 94 | 92 |
| My listings | 20 | 2 | 43 | 95 | 92 |
| Inbox | 9 | 0 | 18 | 94 | 92 |
| Admin home | 15 | 0 | 37 | 38 | 34 |
| Admin listings | 18 | 0 | 40 | 46 | 34 |

## Findings, largest first

1. **OPcache is not loaded** in `tools\php84`. PHP recompiles the framework on
   every request. The DLL is present and loads.
2. **The server handles one request at a time.** Pages, assets, fonts and photos
   queue behind each other. Photos go through Laravel (`MediaController`), so each
   one costs a framework request. `PHP_CLI_SERVER_WORKERS` does not work on Windows.
3. **All translations are sent with every navigation** (34 to 92 KB, depending on
   language).
4. **No prefetching** on any of the internal links.
5. **First visit weight**: no compression from `php -S` (the two main scripts are
   about 490 KB raw); the Arabic font (162 KB) also loads on Turkish pages.

Not problems: MapLibre is already loaded only when a map is needed; no serious
N+1; a redirect through the whole middleware stack takes about 8 ms. Indexes
cannot be judged from this little data.

## Server choice

- No Apache, nginx or IIS service was found. `tools\php84` contains
  `php8apache2_4.dll`, but there is no Apache to load it.
- Smart App Control is enforcing. A downloaded Apache or nginx build may be
  blocked, and it must not be bypassed.
- IIS is signed by Microsoft but is a system-wide Windows feature needing
  administrator rights, which could affect other projects.
- Recommendation: keep `php -S`, add OPcache, re-measure, then decide about Apache.

## Proposed stages

1. OPcache in `C:\Users\ZBook\tools\php84\php.ini` (that copy only): `zend_extension=opcache`,
   `opcache.enable=1`, `opcache.memory_consumption=192`,
   `opcache.max_accelerated_files=20000`, timestamps still checked. Undo by removing the lines.
2. Send translations once per language with an Inertia 3 once prop keyed by locale.
3. Prefetch: on hover for portal and admin menus; on mouse press for public
   links; none for pages that change state when read (inquiry thread, notification
   open). Clear the cache (`router.flushAll()`) on logout and login.
4. Progress bar delay from 250 ms to 500 ms, after stages 1 to 3.
5. First visit: avoid the Arabic font download on non-RTL pages, shrink the
   larger home images.
6. Apache, only if wanted after re-measuring.

## Risks

- Do **not** run `config:cache` locally: a cached configuration ignores the
  test database override, so the test suite could wipe the development database.
- Hover prefetch on public pages would inflate page and listing view counts.
- Prefetched pages can be up to 30 s old (availability, price, unread counts).
- A once prop must change its key with the language, or the old language stays.
- `php -S` remains single-threaded until the server is replaced.

## Not measured yet

Admin click navigation, map pages, form submissions, each of the six languages
separately, and behaviour with a large data set.

## Results (2026-12-16)

Implemented:

1. OPcache in `C:\Users\ZBook\tools\php84\php.ini` (backup `php.ini.before-opcache`).
   `opcache.revalidate_freq=2`: with 0 every request rechecked every file, and
   pages took 0.4 to 1.2 s. Code edits are picked up within 2 seconds.
2. Translations are an Inertia once prop keyed by language and file time.
3. Prefetch: hover in portal and admin menus, mouse press on public links. All
   prefetched pages are dropped on any non-GET visit and on passkey login.
4. Progress bar delay 500 ms.
5. Arabic font removed from the default font list; two home images recompressed.

| Measure | Before | After |
|---|---|---|
| Server time, public pages | 650 to 2289 ms | 208 to 395 ms |
| Server time, admin pages | 743 to 821 ms | 151 to 220 ms |
| Server time, publisher pages | 737 to 851 ms | about 390 to 470 ms; My listings 1033 ms in one run of 5 |
| Public click | 2150 to 2771 ms | 150 to 412 ms |
| Portal or admin click after hovering 0.4 s | 2284 to 4228 ms | 17 to 44 ms |
| Signed-in click payload (publisher) | about 94 KB | about 2 to 3 KB |
| First visit, Home | 1.39 MB, load 2.8 s | about 0.9 MB, load 1.4 s |
| First visit, Search | 1.03 MB, load 1.6 s | 0.73 MB, load 1.5 s |

Click timings "before" and "after" were taken with slightly different scripts
(a cached page does not fire the event the first script waited for).

Checks: full Pest suite 225 of 225, then Phase 4 folder 35 of 35 with one new
test; Pint, PHPStan, `tsc` and the production build passed; formatting passed.
The type-aware lint step of `npm run check` could not start (`spawn UNKNOWN`),
cause not established.

Remaining: the server still handles one request at a time; photos still go
through Laravel; no compression; the first request after a server restart is slow.
