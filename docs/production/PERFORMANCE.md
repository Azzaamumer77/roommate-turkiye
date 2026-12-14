# Performance

## Method

A separate database (`roommate_turkiye_perf`) with 500 publishers, 5,000 published listings and about 200,000 events. Pages rendered in-process on a Windows laptop with PHP 8.4, five times each, median shown. This excludes web server, network, browser and concurrent users. It is **not a load test**.

## Results

| Page | Median | Queries | SQL time |
|---|---|---|---|
| Home | 308 ms | 16 | 143 ms |
| Search, no filter | 340 ms | 18 | 164 ms |
| Search by district, price, sorted | 236 ms | 19 | 37 ms |
| Search by university | 332 ms | 21 | 132 ms |
| Search page 200 | 396 ms | 18 | 190 ms |
| Listing page | 157 ms | 22 | 46 ms |
| Admin overview | 218 ms | 12 | 110 ms |
| Admin listings | 173 ms | 13 | 16 ms |
| Admin analytics (30 days) | 543 ms | 7 | 443 ms |

## Findings

- **Fixed (High):** server-side rendering was enabled without a rendering server. Every page took 2.1–2.6 s; after the fix, 0.1–0.6 s. On Linux the penalty would have been smaller but pointless.
- Query counts stay between 5 and 22 whatever the page size: no N+1 pattern seen.
- Lists are paginated. Publisher's own listings page and the moderation report list are not (the latter is capped at 50).
- Two candidate indexes (listings by status and publish date; events by date) made no measurable difference and were not added.
- The public visibility count and first page cost about 50 ms each at 5,000 listings. Revisit at around 50,000.
- Analytics counts raw events. Above a few hundred thousand events a month, add a daily summary table.
- The home page asks the search for a full page to show six cards (Low).
- Frontend: main script 100 kB (32 kB gzip); map 1,127 kB (309 kB gzip) plus a 524 kB worker, loaded only when a map is shown.
- Images: resized WebP variants; public ones cached 1 hour with revalidation. With object storage, photos still pass through PHP: consider short-lived signed URLs or a CDN if traffic grows.
- Cache, sessions and queue use the database. Nothing measured here justifies Redis.
- Production: run `php artisan optimize` and enable OPcache.
