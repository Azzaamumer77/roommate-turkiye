# System Architecture

Status: **Phase 0 draft, awaiting approval** (2026-12-13)

## 1. Shape
A modular Laravel monolith: one codebase, one MySQL database, one deployment. Inertia connects Laravel to React, so there is no separate public API.

```
Browser (React + TS, service worker)
      │  HTTPS / Inertia
Laravel ── Inertia SSR (Node process, for public pages)
  ├─ MySQL 8.4
  ├─ Queue worker + scheduler (database driver first, Redis later)
  ├─ Object storage + CDN (media)
  ├─ Google Maps Platform
  └─ GA4 (only after consent)
```

## 2. Modules
| Module | Covers these requested domains |
|---|---|
| Identity | Authentication, Users |
| Reference | Universities, Nationalities, Locations |
| Property | Properties, Rooms and Bed Spaces |
| Listing | Property Listings |
| Occupancy | Occupants, consent, resident aggregates |
| Media | Media |
| Search | Search |
| Compatibility | Compatibility |
| Engagement | Favorites, Sharing |
| Analytics | Platform analytics |
| Market | Housing Market Intelligence |
| Moderation | Moderation, reports |
| Notifications | Notifications |

Administration is a delivery layer (controllers and pages) over these modules, not a module with its own business rules.

### Dependency rules
- Reference and Identity depend on no other module.
- Property depends on Reference. Listing depends on Property. Occupancy depends on Property and Reference.
- Search, Compatibility and Market read from other modules and never write to them.
- Analytics and Notifications react to events. No module calls Analytics tables directly.
- Controllers validate, authorize and delegate. Business rules live in Actions and Services.
- Pest architecture tests enforce these rules.

## 3. Folder structure
```
app/
  Domains/
    Listing/
      Actions/  Data/  Enums/  Events/  Jobs/  Listeners/
      Models/   Policies/  Queries/  Services/
    Identity/  Reference/  Property/  Occupancy/  Media/  Search/
    Compatibility/  Engagement/  Analytics/  Market/
    Moderation/  Notifications/
  Http/
    Controllers/{Public,Account,Admin}/
    Middleware/  Requests/{Module}/  Resources/
  Providers/
config/            compatibility.php, privacy.php, analytics.php
database/          migrations/  factories/  seeders/  data/ (reference datasets)
resources/js/
  pages/{public,account,admin}/
  features/{listing,search,map,compatibility,occupancy,sharing}/
  components/ui/   (shadcn)
  layouts/  hooks/  lib/  types/
lang/{tr,en}/
routes/            web.php  account.php  admin.php
tests/{Arch,Feature,Unit,Browser}/
docs/
```
Subfolders are created when first needed. The starter kit's own folder layout wins wherever it differs.

## 4. Rendering and SEO
- Inertia SSR for public pages. This requires a long-running Node process in production, so basic shared hosting is not suitable.
- Listing URL: `/ilan/{slug}-{public_id}` (English equivalent under `/en/`). A changed slug redirects permanently.
- Server-rendered title, description, canonical, `hreflang`, Open Graph tags (needed for WhatsApp and Facebook previews) and JSON-LD.
- Generated sitemaps. Expired listings stay reachable, marked unavailable and `noindex`.

## 5. Google Maps
- Libraries: `@vis.gl/react-google-maps` and `@googlemaps/markerclusterer`. Maps load lazily, only where a map is shown.
- Two keys: a browser key restricted by HTTP referrer and API, and a server key restricted by IP. Both in environment variables. Set quotas and budget alerts before launch.
- The province, district and neighborhood hierarchy comes from our own reference tables, not from Google responses. Search filters work without any Google call.
- The lister picks an address with Places Autocomplete and confirms a pin. Google's terms allow caching Places latitude/longitude for only 30 consecutive days, while place IDs may be kept indefinitely. **Legal check needed** on how a user-confirmed pin is treated before we store coordinates long term.
- Public pages show an approximate location (offset circle). The exact address is never sent to the browser for a guest.
- Costs are per product with monthly free caps. Verify current prices on Google's pricing page before launch.

## 6. Media
- Laravel filesystem abstraction: local disk in development, S3-compatible storage with CDN in production. Provider and region are undecided (KVKK cross-border rules apply).
- Uploads go directly to storage with signed URLs; the server validates the real content type, size and dimensions.
- Queued jobs create image sizes (WebP), **strip EXIF data including GPS**, and generate video posters.
- Video, proposed limits: MP4/MOV, 60 seconds, 100 MB, one per listing, transcoded with FFmpeg to H.264. A managed video service is the fallback if transcoding load becomes a problem.
- Media stays private until the listing passes moderation.

## 7. Analytics
Two layers that are never mixed: GA4 for marketing views, and first-party tables as the source for the admin dashboard.

| Event | What it really means |
|---|---|
| `share_clicked` (channel) | A share button was pressed. Not proof of a share. |
| `link_copied` | The copy action succeeded. |
| `native_share_completed` | The browser's share promise resolved. Does not prove delivery. |
| `shared_link_visit` | Someone arrived through a tagged link. The only evidence a share was used. |

- Server-side capture for listing views and searches; client events for interactions; bots filtered.
- **Without consent:** aggregate counts with no persistent identifier. **With consent:** persistent visitor ID, user journeys, returning visitors, GA4. So unique and returning figures cover consenting visitors only, and the dashboard says so. The legal basis for both paths needs counsel.
- UTM and referrer are stored on the session.
- Live visitors: a five-minute activity window, polled by the admin page. WebSockets (Reverb) only if polling proves inadequate.
- Raw events are kept for a limited period (proposed 13 months); daily aggregates are kept long term.
- No IP addresses in analytics tables.

## 8. PWA
- Web app manifest, icons, install prompt, offline fallback page.
- Service worker built with `vite-plugin-pwa` / Workbox. Cache only hashed static assets and public images. **Never cache authenticated pages or Inertia responses**, so one user's data cannot be shown to another.
- A new build must force clients to update (stale asset versions).
- Push notifications come later; iOS supports them only for installed web apps.
- The Laravel starter kit currently aliases Vite to Vite+ core, so plugin compatibility must be proven by a short spike before committing.

## 9. Search
MySQL first: composite indexes, a spatial index for map bounds and radius, and normalized Turkish search keys (İ/I/ı/i, ş, ğ, ç, ö, ü). Search sits behind an interface so Laravel Scout with an external engine can replace it when measurements justify it.

## 10. Security
- Policies on every model; public identifiers are non-sequential.
- Rate limits on login, registration, contact reveal, search, event ingestion and uploads.
- Two-factor authentication mandatory for staff; staff actions written to an audit log.
- Encryption at rest for sensitive columns; no personal data in logs.
- CSP, secure cookies, HTTPS only; secrets only in environment variables.
- **Fraud is the main product risk** (deposit scams, stolen photos): verified email and phone before publishing, pre-moderation at launch, report button, duplicate image detection later, safety warnings on listing pages.
- Backups with tested restores.

## 11. Scaling path
In order, each only when measured: cache public pages and reference data → Redis for cache, sessions, queues → separate queue workers → CDN tuning → read replica → external search engine → partition or move analytics events. No microservices.
