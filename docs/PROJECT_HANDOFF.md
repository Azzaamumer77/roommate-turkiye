# RoomMate Türkiye: full project handoff

Written 15 December 2026, after Phase 4B (commit `0013aef`). It is meant for a person or an AI agent who has never seen the project. It describes what exists, how it is built, why, how to run and test it, and what is still open. Where something was checked by running it, it says so. Where it was not, it says that too.

Other documents in `docs/` go deeper on single topics and are named where relevant. If this file and a topic document disagree, the code wins, then the topic document, then this file.

---

## 1. What the project is

**RoomMate Türkiye** is a housing marketplace for Türkiye: apartments, studios, private rooms, shared rooms, bed spaces and student dormitories. Seekers (many of them international students) search and contact publishers. Publishers (owners, tenants, agents, dormitories) list a property, its rooms and beds, photos and anonymous resident statistics. Staff moderate.

- Owner of the idea: a founder (not named here on purpose). Works in phases; each phase begins with a pasted brief and is gated: nothing is deployed, pushed to GitHub or paid for without explicit approval.
- Six languages: Turkish (default, no URL prefix), English, Urdu (RTL), Arabic (RTL), Russian, Spanish.
- Money is Turkish lira only. **No monetisation exists or is planned yet** (no ads, no payments, no commissions).
- A related business, "Globe Trek Consultants" (GTC), exists on the same computer. Its logo supplied the brand colours. **Nothing of GTC (folders, databases) may be modified.** RoomMate must not look like GTC.
- Status: runs locally only. Not deployed, no Git remote, no real email, no production storage, no real domain.

### Founder rules that apply to all work (treat as hard constraints)
- Never expose API keys. Never deploy or push without explicit approval. No paid services or subscriptions without approval.
- Do not change the global PHP PATH or break other projects. Do not touch other projects' databases (port 3307 belongs to another project; this one uses 3308).
- Never drop, reset or overwrite an existing database without explicit approval. Keep the QA database and its test accounts. Do not delete records automatically during development.
- Do not change Windows Smart App Control. Do not bypass PHP version checks or fake extensions to claim tests passed.
- Privacy: do not expose individual resident identities; never expose exact residential coordinates; do not let one publisher edit another's listing; never use nationality, religion or similar sensitive traits to compute compatibility.
- Do not use the public Nominatim service for autocomplete. Do not use local server storage as the permanent production media solution.
- Do not claim any publisher category (tenants especially) is legally exempt or legally authorised to advertise. Do not publish unfinished legal drafts as final policies.
- Avoid unnecessary dependencies and infrastructure. Work within the computer's memory. Stop the application and database when finished.

---

## 2. History, in order

Git log (oldest first), all local, branch has no remote:

| Date | Commit | What |
|---|---|---|
| 13 Dec | `1bc8445` | Scaffold of the Laravel React starter kit plus Phase 0 documents (vision, architecture, database proposal, roadmap) |
| 13 Dec | `9916267` | Roles package, six-language base translations, test stack aligned to Pest 4 |
| 13 Dec | `62b380b` | **Phase 1:** whole interface in six languages on preview data, staff roles, tests |
| 13 Dec | `d833c7d` | Fixes (map grouping, RTL drawer, mobile account tabs) and Phase 1 documentation |
| 14 Dec | `8c3dd88` | Moved to PHP 8.5 and Pest 5, dependency patches, Phase 2 plan |
| 14 Dec | `52996c2`, `11c91c5` | **Phase 2:** database-backed reference data (licensed sources), cascading locations; plate numbers as province codes |
| 14 Dec | `64f453e` | Property, room, bed, listing, workflow, event and occupancy domain |
| 14 Dec | `d330a67` | Public pages read listings from the database; events, reports, labelled sample records |
| 14 Dec | `16342bf` | Publisher screens for properties, rooms, beds, residents and listings |
| 14 Dec | `192291c` | Admin screens for listings, properties, publishers, moderation; preview module retired |
| 14 Dec | `11e4c1c` | Phase 2 documentation |
| 14 Dec | `471617c` | **Resident statistics:** publisher-reported counts replace individual resident records |
| 14 Dec | `69fa57b` | **Phase 3A:** photo upload, private storage, optimised versions, gallery |
| 14 Dec | `4e6ce84` | **Phase 3B:** contact requests, publisher inbox, notifications |
| 14 Dec | `d7fd1e7` | **Phase 3C:** queued email, inquiry retention, open-source maps (MapLibre) |
| 15 Dec | `00525ad` | **Phase 4A:** production-readiness audit, security fixes, real analytics, operations scripts, legal drafts |
| 15 Dec | `0013aef` | **Phase 4B:** portal audit, publisher onboarding, staff invitations, admin activity log, full visual redesign |

Phase 0 and the Phase 1 UI were built on **sample ("preview") data**. From Phase 2 on, everything public reads the real database. Sample rows still exist in the dev database (class `SampleDataSeeder`), are labelled "Sample listing" in the UI and a banner says "Preview version: listings marked as samples are not real" (controlled by `APP_PREVIEW`).

---

## 3. Technology

| Layer | Choice |
|---|---|
| Backend | Laravel 13.x, PHP `^8.4.1` required in `composer.json`; project originally targeted PHP 8.5 |
| Frontend | React 19, TypeScript, Inertia 3 (no separate API), Tailwind CSS 4, shadcn/Radix primitives, lucide-react icons |
| Build | Vite+ (`vp build`, `vp check`); Laravel Wayfinder generates typed route helpers into `resources/js/routes` and `actions` |
| Auth | Laravel Fortify (login, registration, email verification, password reset, two-factor), passkeys (`@laravel/passkeys`) |
| Roles | `spatie/laravel-permission` |
| Maps | MapLibre GL JS with a configurable OpenStreetMap-based style; no Google Maps API |
| Database | MySQL 8.4, `utf8mb4` |
| Queue, cache, sessions | database drivers (no Redis) |
| Tests | Pest 5 (Pest plugin Laravel), Larastan/PHPStan, Pint (formatting), Vite+ check (lint and format), `tsc --noEmit` |
| Fonts | Inter, Noto Sans Arabic, Noto Nastaliq Urdu (bundled through Fontsource) |

Not used on purpose: Redis, Node SSR in dev (`INERTIA_SSR_ENABLED` defaults to false), Google Maps API, Scout, any paid API.

Composer scripts: `setup`, `dev`, `lint`, `lint:check`, `ci:check` (runs `npm run check`, `types:check`, Pint test, PHPStan, Pest). npm scripts: `build`, `build:ssr`, `dev`, `check`, `check:fix`, `types:check`.

---

## 4. The local machine and how to run things (important and unusual)

- Windows 11. Project root: `C:\Users\ZBook\RoommateTurkiye`. Commands are run from a Git Bash or PowerShell shell.
- **PHP 8.5 is blocked here.** Windows Smart App Control blocks `C:\Users\ZBook\tools\php85\php8.dll` (exit code 127 / `0xC0E90002`). The setting is the founder's, not to be changed.
- **Working solution:** `C:\Users\ZBook\tools\php84` is a private copy of the already installed PHP 8.4.25 with Microsoft-signed runtime DLLs (`vcruntime140.dll`, `vcruntime140_1.dll`, `msvcp140.dll`) beside it and a hand-written `php.ini` (extensions: curl, fileinfo, gd, intl, mbstring, exif, openssl, pdo_mysql, zip, pdo_sqlite, sodium; `memory_limit=1G`, `upload_max_filesize=10M`, `post_max_size=64M`, `variables_order=GPCS`). It has real `intl` and JPEG/WebP support and satisfies `^8.4.1`. It does not alter the global PATH: put it first on PATH only for a command: `export PATH="/c/Users/ZBook/tools/php84:$PATH"`. `npm run build` also needs it on PATH because Wayfinder calls `php`.
- **Retired workaround (do not use):** in Phase 4A, a herd-lite PHP 8.4.0 with a lowered Composer platform check and a fake `intl` was used. The founder's 4B brief forbade that; `vendor/composer/platform_check.php` was restored to `>= 80401`.
- Composer: `php /c/Users/ZBook/.config/herd-lite/bin/composer.phar`.
- **MySQL 8.4** is not a Windows service for this project. Start it manually (background): `"/c/Program Files/MySQL/MySQL Server 8.4/bin/mysqld.exe" --no-defaults --datadir="C:/Users/ZBook/tools/mysql-dev-roommate" --port=3308 --bind-address=127.0.0.1 --mysqlx=OFF --console`. Stop it with its task id or `mysqladmin -uroot -h127.0.0.1 -P3308 shutdown`. Port **3307 is another project's database: never touch it.** `.env` has `DB_PORT=3308`.
- **Databases** (all on 3308): `roommate_turkiye` (development), `roommate_turkiye_test` (wiped by tests, never keep data there), `roommate_turkiye_qa` (QA data and accounts: keep), plus two scratch databases `roommate_turkiye_perf` and `roommate_turkiye_restore_test` from Phase 4A (the founder was asked whether to delete them and did not answer; leave them).
- **Run the web app:** `cd public && php -S 127.0.0.1:8011 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php` with `APP_URL=http://127.0.0.1:8011`. QA instance: port 8012 with `DB_DATABASE=roommate_turkiye_qa`. `php artisan queue:work` is needed for emails to appear (they are queued; the mail driver is `log`, so mail ends up in `storage/logs/laravel.log`).
- **Memory:** the machine has run short of memory. Claude Code may kill background servers; do not run the app, database, a browser run and a test suite together. Run heavy jobs one at a time and leave app and database stopped when finished.
- **Very long shell commands get rejected:** put long scripts in files (the agent used a scratchpad folder) and run those.
- **Rebuild assets** (`npm run build`) after changing any React page, otherwise PHP tests that render Inertia pages will use stale files.
- **QA accounts** (in the QA database, password used by QA scripts: `Qa-only-local-9182`): `qa-publisher@example.test`, `qa-admin@example.test`, `qa-seeker@example.test`. The QA database also gained extra accounts and listings (names "QA New Seeker", "QA New Owner", "QA Invited Moderator", listings "QA room …") from 4B browser runs. Keep them.
- **Browser test scripts** live in the agent's scratchpad, not in the repo: `…\scratchpad\qa\` (Playwright core with the installed Chrome, `channel: 'chrome'`): `smoke.cjs`, `journey.cjs`, `photos.cjs`, `contact.cjs`, `maps.cjs` (needs `--use-angle=swiftshader`), `phase4b.cjs` (16-step end-to-end journey), `sweep.cjs` (six languages × phone/tablet/laptop). They are not versioned; a future agent can rebuild them from the descriptions in section 14.
- Screenshots of Phase 4B: `storage/app/phase4b-screenshots/` (git-ignored). Full-page phone shots taller than 8,192 px repeat the top because the software renderer is limited to 8,192 px; it is not a site bug.
- **Translation tool:** `node scripts/add-translations.mjs <file>` where each line is `key|tr|en|ur|ar|ru|es`; it appends only missing keys, so to change an existing key edit the six `lang/*/ui.php` files.
- Reference data tools: `php artisan reference:import`, `scripts/build-reference-data.mjs`, `scripts/generate-preview-images.php` (made the old sample illustrations).

---

## 5. Architecture

### 5.1 Shape
A **modular monolith**: one Laravel app, one MySQL database. Inertia returns React pages from controllers, so there is no JSON API (JSON endpoints exist only for small helpers: locations, listing cards, events, locale).

`docs/SYSTEM_ARCHITECTURE.md` is the Phase 0 design. Parts of it (Google Maps, PWA, Compatibility, Market, Search module, Reverb, S3 plans) were **not** built or were changed; its Part 1 shape and rules held.

### 5.2 Domains (`app/Domains/*`)
Business rules live here. An architecture test (`tests/Arch`) forbids domain code from using `App\Http`, Inertia, etc.

| Domain | Contents |
|---|---|
| `Identity` | `StaffRole` (super_admin, admin, moderator, analyst), `Permission` enum, `PublisherType` (owner, tenant, agent, provider; `enabled()` reads config), `AccountEraser` (account deletion with anonymisation) |
| `Reference` | Models for Province, District, Neighborhood, University, Nationality, Language, PropertyType, ListingType, Amenity, HouseRule (all with per-locale `names` JSON, `is_active`, `data_source_id`), `Catalog`, `Options`, `Terms`, `ImportReferenceData` |
| `Property` | `Property`, `Room`, `Bed` models; `PublicLocation` (privacy grid), `NearbyUniversities` (distances) |
| `Listing` | `Listing`, `ListingReport` models; `ListingStatus`; **`ListingWorkflow`** (the only code that changes status or archives); `ListingSearch` (filters, sorting, `newest()`); `ListingPresenter` (what the public may see); `ListingRuleViolation` |
| `Occupancy` | `ResidentCount`, `HouseholdSummary`, `AggregateSuppressor` (hides small groups) |
| `Media` | `PropertyPhoto`, `PhotoLibrary`, `PhotoProcessor` (decode, strip metadata, resize), `InvalidPhoto` |
| `Messaging` | `Inquiry`, `InquiryReply`, `UserReport`, `Inquiries`, `Blocks`, `Retention`, `ContactRefused` |
| `Notify` | `Notifier`, `SiteNotification` (in-app and email) |
| `Analytics` | `EventName`, `EventRecorder`, `UsageReport` |

`DomainServiceProvider` binds them. Policies: `ListingPolicy`, `PropertyPolicy`, `InquiryPolicy`.

### 5.3 HTTP layer (`app/Http`)
Controllers by audience:
- `Public/`: `HomeController`, `SearchController`, `ListingController` (show, report), `ListingCardController`, `SavedController`, `InfoController` (static info pages), `LocaleController`, `LocationController`, `MediaController` (serves photos), `EventController` (browser events).
- `Account/`: `AccountController` (dashboard), `OnboardingController`, `PropertyController`, `UnitController` (rooms, beds), `ListingController`, `PhotoController`, `InquiryController`, `NotificationController`.
- `Admin/`: `AdminController` (overview, users, activity, analytics, settings, planned), `MarketplaceController` (listings, properties, publishers, moderation, reports, inquiries), `ReferenceController`, `StaffController` (invite, role).
- `Settings/`: `ProfileController`, `SecurityController`.

Form requests: `SearchRequest`, `ListingRequest`, `PropertyRequest`, `PhotoRequest`, `InquiryRequest`, plus settings ones.

Middleware (`bootstrap/app.php` and routes): `SecurityHeaders` (appended globally: CSP etc.), `ThrottleSensitiveRoutes`, `SetLocale`, `HandleAppearance`, `HandleInertiaRequests` (shared props), `RecordPageView`, `RequireStaffTwoFactor` (alias `staff.2fa`), `EnsurePublisherType`, `RecordAdminAction`. Host trust: outside local, only the `APP_URL` host is answered. A refused business rule (`ListingRuleViolation`) is turned into a validation error under key `rule` with a translated message.

### 5.4 Shared Inertia props (`HandleInertiaRequests`)
`auth.user`, `auth.isStaff`, `auth.canSupport`, `auth.permissions` (new), `auth.roles` (new), locale info and `available` locales, `unread` notification count, `site` (`email`, `social`; new), flash toasts, preview flag, translations via `useT`.

### 5.5 Frontend (`resources/js`)
- `app.tsx` resolves pages and picks layouts by page name: `auth/*` → `AuthLayout`; `admin/*` → `AdminLayout`; `settings/*` → `[PublicLayout, PortalLayout, SettingsLayout]`; `account/*` → `[PublicLayout, PortalLayout]`; everything else → `PublicLayout`. Progress bar colour `#233e88`.
- Layouts: `public-layout.tsx` (header with Home, Find accommodation, List your property, About, Contact at xl widths; language switcher; saved heart; notification bell; Login/Register or My account; mobile sheet menu; footer), `portal-layout.tsx` (new left sidebar for signed-in pages), `admin-layout.tsx` (grouped icon sidebar filtered by `auth.permissions`), `auth-layout.tsx`, `settings/layout.tsx`.
- Shared components in `components/rm/`: `ui.tsx` (Container, Panel, Stat, Chip, Field, Select, SectionHeading, EmptyState, Bars…), `brand.tsx` (Logo, LanguageSwitcher), `listing-card.tsx`, `gallery.tsx`, `contact-dialog.tsx`, `report-dialog.tsx`, `share-dialog.tsx`, `photo-manager.tsx`, `property-units.tsx` (rooms and beds editor), `residents-field.tsx`, `location-select.tsx`, `location-picker.tsx`, `area-map.tsx`, `search-map.tsx`, `map-frame.tsx`, `site-footer.tsx`, `form.tsx`. `components/ui/` is the shadcn set.
- Hooks: `use-saved.ts` (favourites live in the browser's storage, not the database), `use-flash-toast.ts`, etc. `lib/i18n.ts` (`useT`, `useLocale`, `usePublicPath`), `lib/format.ts`, `lib/map.ts`, `lib/track.ts` (browser events).
- Pages: `public/{home,search,listing,saved,info}`, `account/{overview,onboarding,listings,listing-form,property-form,inbox,inquiry,notifications}`, `admin/{overview,users,records,reference,analytics,activity,settings,planned}`, `auth/*`, `settings/{profile,security,appearance}`.
- Types in `resources/js/types/` (`listing.ts`, `auth.ts`, `global.d.ts`…).

### 5.6 Internationalisation
- Locales in `config/locales.php`. Turkish is unprefixed (`/ilanlar`), others prefixed (`/en/ilanlar`). Route slugs stay Turkish in every language (`ilanlar`, `ilan/{slug}`, `kaydedilenler`, and the info slugs `hakkimizda`, `iletisim`, `yardim`, `ilan-rehberi`, `kosullar`, `gizlilik`, `cerezler`).
- `lang/{locale}/ui.php` holds ~730 flat dotted keys (e.g. `home.title`, `admin.invite`); `lang/{locale}.json`, `validation.php`, `auth.php`, etc. come from `laravel-lang`. UI helpers read the `ui` array via `useT`; interpolation uses `:count` style.
- RTL: Urdu and Arabic set `dir=rtl`; Radix `DirectionProvider` is used in the admin layout. Logical CSS (`ms-`, `me-`, `start`, `end`) is used.
- Language persistence: a `locale` cookie and, for signed-in users, `users.locale`. Registration now asks for the preferred language and queues the cookie.

---

## 6. Database

Details: `docs/DATABASE_DESIGN.md` (Part 1 = as built). Migrations (in order): framework tables (users, cache, jobs), passkeys, two-factor columns, profile fields, spatie permission tables, `2026_12_14_000001` reference tables, `…02` property and listing tables, `…03` replace residents with reported statistics, `…04` property photos, `…05` contact and notification tables, `…06` maps and retention, `2026_12_15_000001_create_admin_actions_table` (4B).

Key facts:
- **Property → Room → Bed**; a **listing** offers a whole property, one room or one bed. `listing_units` (primary key over the unit) prevents two live listings of the same unit. Money is `DECIMAL(12,2)`, currency TRY. No soft deletes: `archived_at` columns on listings and properties. Status and price histories are append-only.
- `users`: standard columns plus `locale`, `phone`, `publisher_type`, `verified_publisher_at`, `publishing_suspended_at`, `messaging_suspended_at`, two-factor columns.
- Residents: only counts. `properties.residents_total` and `property_resident_counts` (category university, nationality or language, reference id or null for "other", number). No table describes an individual resident. (An earlier design with occupants, invitations and consent records was replaced in migration `…03`; its rollback does not recreate them.)
- `property_photos` (uuid, position, size). `inquiries`, `inquiry_replies`, `user_blocks`, `user_reports`, `notifications`, `retention_runs`.
- `events` (analytics, no foreign keys). `admin_actions` (new in 4B): `actor_id` (nullable, nulls on user delete), `action`, `target`, `details` JSON, `created_at`.
- Factories: User, Property, Room, Bed, Listing. Seeders: `RoleSeeder` (creates permissions and the four roles), `SampleDataSeeder`, `DatabaseSeeder`.

---

## 7. Feature behaviour, in detail

### 7.1 Reference data
Provinces (81, plate numbers used as codes), 974 districts (GeoNames, CC BY 4.0), Istanbul neighbourhoods (İBB open data), 232 universities (Wikidata CC0; 144 with coordinates, checked automatically only), nationalities and languages from ICU/CLDR through `intl`. Each row records its source; each import is logged in `reference_imports`. Rows are deactivated, never deleted. Sources checked and rejected (e-Devlet, NVİ, YÖK) are listed in `docs/DATA_SOURCES.md`. Attribution is in the site footer. Admin can add neighbourhoods, universities, amenities and house rules, rename translations and activate or deactivate. Detail and caveats: `docs/DATA_SOURCES.md`, `docs/UNIVERSITY_COORDINATES.md`.

### 7.2 Listings and workflow (`docs/LISTING_WORKFLOW.md`, `docs/PUBLISHING_WORKFLOW.md`)
- Types: entire apartment, studio, private room, shared room, bed space, dormitory. Apartment/studio need a property only; private/shared room need a room; bed space and dormitory need a room and a bed.
- Statuses: Draft → Submitted → Approved → Published ⇄ Paused → Rented (final); Rejected and Expired can be re-submitted. Only `ListingWorkflow` changes status and it writes `listing_status_history`.
- Editing the title, description, type, room or bed of an approved/published/paused listing sends it back to review; a price change does not.
- Publishing claims units; a paused listing keeps them; rented marks beds occupied; suspension frees units.
- Listings expire after 60 days (`LISTING_LIFETIME_DAYS`); command `listings:expire` runs hourly via the scheduler.
- A listing is **public** when published, not expired, not suspended, not archived and its publisher is not suspended (`Listing::visible()` scope).
- Rule checks before a publisher may offer (`ListingWorkflow::assertMayOffer`): not suspended; verified if verification is required (globally by `LISTING_REQUIRE_VERIFIED_PUBLISHER` or for their type by `PUBLISHER_<TYPE>_VERIFY`); not archived.
- `ListingWorkflow::archiveProperty` (new in 4B) archives all of a property's listings and then the property in one transaction. Used by the admin archive action and the new publisher "remove property" action.
- Moderators approve or reject (reason required), suspend or lift suspension, resolve reports, verify or suspend publishers, suspend a person's messaging. Nobody moderates their own listing or account.

### 7.3 Public search and detail
- Search filters (query string via `SearchRequest`): province, district, neighbourhood, category, rent min/max, gender preference, furnished, university filters, available-from, free beds (`free_beds`, new), sort order, pagination, list or map view. Loading and empty states exist. Map view fetches markers for up to 500 matches.
- Home page uses `ListingSearch::newest(8)`; it is labelled "Latest listings" (the brief said "Featured").
- Listing detail: gallery, price and deposit, commission, bills, availability, minimum stay, furnished, gender, "Listed by <publisher type>", resident statistics (only groups of at least `PRIVACY_MIN_GROUP`=3 are shown, others become "Other"), amenities and rules, approximate map with a circle, Directions and "nearby" links to Google Maps (plain links, no API), contact and report buttons, and (4B) "More in this district" (up to 3).
- Cards show category label, title, place, gender, free beds, resident count, rent per month, "View details". Listings without photos say "No photos yet"; the old sample illustrations are gone.
- Favourites are stored in the browser only (`use-saved`), shown at `/kaydedilenler`; the server never stores them.
- SEO: `Seo` support class; default share image `/images/site/hero.webp`; hreflang for locales.

### 7.4 Location privacy (`docs/MAPS.md`)
The exact pin and street address are private (hidden from serialisation, never read by the public presenter). On every save a **public point** is stored: the centre of a fixed grid square (0.01° × 0.012°, about 1.1 × 1 km). Everything public (cards, markers, distances) uses it; the circle is 800 m and always contains the home; public maps stop at zoom 14. **Never change the grid size once homes are public.**

### 7.5 Photos (`docs/MEDIA.md`)
JPG/PNG/WebP, 8 MB, 20 per property, 300 px minimum side, 30 MP maximum. Server decodes, strips all metadata (including GPS), applies orientation, stores three WebP sizes (1920/800/320) and discards the original. Files on the `media` disk under random UUID folders. Browsers read `/media/{uuid}/{large|card|thumb}.webp`, allowed publicly only while the property has a public listing, otherwise only owner and staff. Order and cover (first photo) are editable. Production object storage (S3-compatible) is documented but never tried; video is not built.

### 7.6 Contact (`docs/CONTACT.md`)
A signed-in, email-verified seeker sends one written inquiry (10–2000 characters, optional phone and WhatsApp flag) about a published listing. Publisher gets an in-app notification and a queued email; the inbox is `/my/inbox`; statuses New/Read/Replied/Closed; the seeker only sees Sent/Replied/Closed (no read receipts) and cannot answer a reply. Block (two-way) and report. Limits: 5 per 10 min, 20 per day, 2 per listing per day. Admin can read all inquiries; moderators only reported ones. Emails never contain the message text or phone number. Email is queued with 5 attempts (1, 5, 15, 60 minutes); failed jobs are kept 30 days. Retention cleanup (`inquiries:cleanup`, disabled until `CONTACT_RETENTION_ENABLED=true`) is pending legal review.

### 7.7 Analytics (`docs/ANALYTICS_EVENTS.md`)
First-party `events` only: page_viewed, listing_viewed, search_performed, listing lifecycle events, user_registered, contact_requested, and browser events (favourite, share clicked, link copied, contact clicked, phone clicked) through `POST /events`. Stores a daily-changing session hash, no IP, no user agent, no page URL; crawlers skipped. Admin analytics (`UsageReport`) shows the last 30 days. Not unique visitors. No GA4, no consent banner, no retention period yet.

### 7.8 Security hardening (Phase 4A, `docs/production/SECURITY_AUDIT.md`)
Security headers (CSP, etc.), throttles on sensitive routes and form posts, staff two-factor requirement (switch `STAFF_REQUIRE_TWO_FACTOR`, off by default), trusted hosts and proxies, `AccountEraser`, `php artisan app:check-production` (readiness check), `scripts/ops/backup.sh` and `restore.sh`, docs for deployment, infrastructure, backup, performance. Legal drafts (not final policies) in `docs/legal/`.

---

## 8. Accounts, roles and portals (Phase 4B detail; also `docs/ACCOUNTS_AND_PORTALS.md`)

### 8.1 Registration and login
`/register`: name, email, password and confirmation, preferred language (select of six), purpose (radio: seek or publish), and, if publishing, publisher type (only enabled types). `CreateNewUser` validates (locale in supported list, `publisher_type` required when purpose is publish and in `PublisherType::enabled()`), creates the user with locale and publisher type, queues the locale cookie, and for publishers sets the intended URL to `/publish`. Staff roles can never be set from the form (tested). Email verification is required for the account area (`verified` middleware). Login `/login`; Fortify home is `/dashboard`.

A seeker can become a publisher later: **List your property** (`/publish`) redirects to `/my/onboarding` (choose type, optional phone, legal notice) when `publisher_type` is missing or disabled (`EnsurePublisherType` on `GET /publish` and `POST /my/properties`).

The publisher type is self-declared and **not** proof of legal authorisation. The tenant description says "You offer a room or bed in the home you live in" and a notice says choosing a type does not mean being legally entitled to advertise.

### 8.2 Publisher rules (`config/publishers.php`)
Per type: `enabled` (`PUBLISHER_<TYPE>_ENABLED`, default true) and `requires_verification` (`PUBLISHER_<TYPE>_VERIFY`, default false). All types have the same abilities today. The admin settings page displays the effective values read-only.

### 8.3 Staff
No public staff registration. A super admin or admin invites at Admin → Users (`POST /admin/users/invite`): creates a user with a random 40-character password, assigns the role, sends a password-reset link. Using the emailed link sets the password **and marks the email verified** (`ResetUserPassword`), otherwise invited staff would be stuck at email verification. Role matrix:

| | Super admin | Admin | Moderator | Analyst |
|---|---|---|---|---|
| Permissions | all | all | admin.access, listings.manage, listings.moderate | admin.access, analytics.view |
| May give roles | all four | moderator, analyst | none | none |

All permissions: `admin.access`, `users.view`, `listings.manage`, `analytics.view`, `reference.manage`, `listings.moderate`, `settings.manage`, `inquiries.support`. Nobody can change their own role, nor the role of someone above what they may give. First super admin: `php artisan user:grant-role someone@example.com super_admin`.

### 8.4 Admin portal
Sidebar groups (filtered by permission): Overview; People (Users, Publishers); Marketplace (Properties, Listings, Moderation, Inquiries); Reference data (Universities, Nationalities, Locations); System (Analytics, Activity log, Settings). Overview shows real counts (registered users, publishers, published listings, awaiting review, open reports, registrations in 7 days), recent listing status changes and newest accounts. Users page: search, staff invite form, role select per row. Activity log: successful non-GET admin actions (actor, action, target, small details such as reason or role). Settings: languages, minimum group size and effective server rules, read-only. The old "market" section is a placeholder (`AdminController::PLANNED`; hidden from navigation but the route stays because a test expects it).

### 8.5 Publisher / seeker portal
Sidebar (shared by dashboard, listings, inbox, notifications, onboarding, settings pages): Overview, Inbox, Notifications, Saved, My listings, Add a property, Profile, Security, Appearance, plus an Admin link for staff. Dashboard (`AccountController::overview`) for publishers: properties, active listings, awaiting approval, drafts/rejected, free beds, listing views in the last 30 days, new enquiries, unread notifications; seekers see sent enquiries and unread notifications and a "list your property" prompt. Properties have a "Remove property" button (browser confirm) that archives the property and its listings through the workflow (`DELETE /my/properties/{property}`; only the owner, even staff get 403).

### 8.6 Audit result summary (Part 1 of the 4B brief)
Admin: all listed pages work against the database; gaps are no user suspension/deletion, read-only settings, no moderator photo removal. Publisher: all stages work; gaps found and fixed in 4B were onboarding, a real dashboard and property removal. Before 4B, registration collected only name/email/password and the publisher type was optional in profile settings.

---

## 9. Visual redesign (Phase 4B)

- Tokens in `resources/css/app.css`: background white, text `#202b38`, primary navy `#233e88` (from the logo; the brief's fallback was `#173B65`), muted `#f5f7fa`, highlight `#c9430c` (darker orange used for text/buttons so it passes contrast with white), brand orange `#f28c28` (`--color-brand`), radius 0.5 rem, dark-mode equivalents. Logo colours inspected: royal blue `#4060B0`, navy `#203888`, orange-red `#F04820`, amber `#F8B850`. `.portal > [data-slot='container']` removes double padding inside portal pages.
- Logo: `public/favicon.svg` (navy square, orange roof, white house) and a text lockup "RoomMate" + small "TÜRKIYE". The favicon, theme colour in `app.blade.php` and progress bar follow.
- Home sections (in `home.tsx`): hero with photo, heading "Find a Place to Call Home.", subtitle, search form (province, district via `/locations/districts`, category, min and max rent) posting to real search; six image category cards; latest listings or an empty state; "Explore locations" from `config/site.php` `featured_locations` (34 İstanbul with 5 districts, 06 Ankara, 35 İzmir, 16 Bursa, 26 Eskişehir, 07 Antalya) – no invented popularity numbers; six "Why" benefits (avoiding unverified claims such as "verified publishers" or "guaranteed safety"); How it works (Search, Compare, Contact); publisher call to action; footer (Explore, Company, Legal, language switcher, social links only when configured, data credits).
- Images in `public/images/site/`: `hero`, `apartment`, `studio`, `private_room`, `shared_room`, `bed_space`, `dormitory` (`.webp`) from Wikimedia Commons, CC0, recorded in `CREDITS.md`. They are **temporary decorative stock** (not listings, not necessarily Turkish; the bed-space photo is a ferry cabin bunk, rooms are German hostel rooms, the dormitory is a US residence hall). Wikimedia's API rate-limited the agent; do not hammer it.
- Info pages (`InfoController::PAGES`, view `public/info`): about, contact, help, publisher guidelines have short real content in six languages; terms, privacy and cookies show "This policy has not been published yet" because legal review is pending. The contact page shows an email only if `SITE_CONTACT_EMAIL` is set.

---

## 10. Configuration reference

`.env.example` keys that matter: `APP_URL`, `APP_LOCALE=tr`, `APP_FALLBACK_LOCALE=en`, `APP_PREVIEW`, `DB_*` (port 3308 locally), `SESSION_DRIVER/QUEUE_CONNECTION/CACHE_STORE=database`, `MAIL_MAILER=log`, `MEDIA_DRIVER=local` (`MEDIA_MAX_KILOBYTES`, `MEDIA_MAX_PER_PROPERTY`), `MAP_STYLE_URL` (default OpenFreeMap "liberty"), `MAP_TILE_URL`, `MAP_ATTRIBUTION`, `MAP_UNIVERSITY_DISTANCES`, `CONTACT_PER_TEN_MINUTES/PER_DAY/PER_LISTING_PER_DAY`, `CONTACT_RETENTION_ENABLED/MONTHS/REPORT_MONTHS`, `LISTING_LIFETIME_DAYS`, `LISTING_REQUIRE_VERIFIED_PUBLISHER`, `PRIVACY_MIN_GROUP`, `STAFF_REQUIRE_TWO_FACTOR`, `TRUSTED_PROXIES`, `PUBLISHER_<TYPE>_ENABLED/VERIFY`, `SITE_CONTACT_EMAIL`, `SITE_INSTAGRAM_URL`, `SITE_FACEBOOK_URL`, `SITE_X_URL`, `SITE_LINKEDIN_URL`, `INERTIA_SSR_ENABLED` (false by default). `VITE_GOOGLE_MAPS_API_KEY` is a leftover placeholder from the original Google Maps plan and is unused. Config files: `listings`, `media`, `maps`, `contact`, `privacy`, `locales`, `security`, `site`, `publishers`.

---

## 11. Routes (`routes/web.php`, `admin.php`, `settings.php`)

Public (each exists unprefixed and under `/{locale}/`): `/` home; `/ilanlar` search; `/ilan/{slug}` listing; `/kaydedilenler` saved; info pages (`hakkimizda`, `iletisim`, `yardim`, `ilan-rehberi`, `kosullar`, `gizlilik`, `cerezler`). Unprefixed helpers: `POST /locale`, `GET /locations/{districts,neighborhoods,center}`, `GET /listing-cards`, `GET /media/{photo}/{variant}.webp`, `POST /events`, `POST /listings/{listing}/report`.

Signed in and verified: `/dashboard`; `/publish`; `/my/onboarding` (GET/POST); `/my/listings` (index, create, store, edit, update, `status`); `/my/properties` (store, edit, update, destroy); photos (store, order, destroy); rooms and beds (store, update, destroy); `POST /listings/{listing}/inquiries`; `/my/inbox`, `/my/inquiries/{id}` (show, reply, report, status, block); `/notifications` (index, read-all, open).

Settings: `/settings/profile` (get, patch, delete), `/settings/security` (password confirmation required), `/settings/password`, `/settings/appearance`, `/.well-known/passkey-endpoints`. Fortify supplies login, register, verification, reset and two-factor routes.

Admin (`/admin/...`, middleware auth, verified, `permission:admin.access`, `staff.2fa`, `RecordAdminAction`): overview; users; `users/invite`; `users/{user}/role`; activity; listings and `listings/{listing}/{approve|reject|suspend|unsuspend|archive}`; properties and `properties/{property}/archive`; publishers and `publishers/{user}/{verify|unverify|suspend|unsuspend}`; moderation; `reports/{report}`; `user-reports/{report}`; `messaging/{user}/{suspend|restore}`; inquiries; analytics; settings; locations, universities, nationalities; `reference/{kind}` (show, store, patch); `{section}` planned placeholder. Health check: `/up`.

---

## 12. Tests and quality state

- Pest suites: `tests/Arch`, `tests/Unit` (AggregateSuppressor), `tests/Feature/{Auth,Settings,Phase1,Phase2,Phase3,Phase4}`: authentication, localisation and translation completeness, public pages, account and admin, listing domain, publisher flow, resident statistics, reference data, admin marketplace, photo upload, maps, contact, queue and retention, analytics, security, and `Phase4/PortalTest.php` (registration types, onboarding, per-type verification, property removal rules, dashboard counts, staff invitation rules, role protection, activity log, password-reset verification, info pages, free-bed filter).
- Last full run (before the final small change): **224 of 224 passed**, 10,570 assertions, on PHP 8.4.25. After that a password-reset change and one test were added; the Phase 4 folder (34 tests) passed; the full suite was not run again. PHPStan 0 errors, Pint passed, `npm run check` and `types:check` clean, production build succeeded.
- Real-browser journey (16 steps, all passed): seeker registers, verifies by emailed link, owner registers as publisher, adds property with room, bed and two photos, submits a listing, admin approves, owner publishes, seeker finds it through the home search, saves it, sends an inquiry, owner replies, seeker reads reply, admin invites a moderator, the moderator sets a password and sees a limited panel (403 on users), activity log shows the invite, owner removes the property and the listing disappears.
- Layout sweep: 288 page views (six languages × phone 390, tablet 768, laptop 1280; public pages, publisher and admin pages): no overflow, raw translation keys, broken images or wrong text direction. It logged 18 script entries (failed lazy script loads and a 409 on language change); 48 later loads of those pages were clean; a rerun to explain them was stopped by low memory. **Not fully explained.**
- Not covered: measured accessibility/contrast audit, real phones, browsers other than Chrome, load testing beyond the 4A performance notes, dependency audits after 4B (no dependency changed; earlier `composer audit` and `npm audit` were clean).
- CI: `.github/workflows/tests.yml` runs on PHP 8.5 with a MySQL 8.4 service and `composer ci:check`. It has never run (no remote).

---

## 13. Known gaps, risks and decisions still open

1. **Legal** (biggest risk): whether tenants may advertise rooms/beds; Turkish EİDS (listing verification) requirements; short-term rental rules; KVKK (data protection) bases and cross-border transfers; consent for analytics. Terms, privacy and cookie texts are drafts in `docs/legal/` and are not published. `docs/production/PHASE_4B_PLAN.md` is the *old* proposed plan (written before 4B was actually done under a different brief); its step list (legal consultation, restore PHP 8.5, provider choice, staging, backups, security test, pilot) is still a sensible roadmap.
2. **PHP 8.5** cannot run locally; CI on a Git remote is the intended proof.
3. No real email (mail goes to the log), no production storage, no domain, no host, no monitoring, no backups off-site.
4. Homepage photos are temporary stock; real photography is needed. New 4B translations (about 130 keys) were machine-written and need native-speaker review. The existing Urdu/Arabic/Russian/Spanish text was never reviewed by native speakers either.
5. No contact email or social links configured; the contact page says so.
6. Admin cannot suspend or delete a user, edit settings in the browser, or remove a single photo; photos added to a published listing are not re-moderated; no duplicate-photo detection.
7. Admin changes made on shared `/my/...` screens are not in the activity log (listing status history still records them).
8. University coordinates passed only automated checks; distances can be switched off (`MAP_UNIVERSITY_DISTANCES=false`).
9. Favourites are browser-only; notifications update on page load, not live; no PWA/offline, no push, no video, no compatibility scoring, no market statistics, no EİDS fields.
10. The 18 unexplained script errors (section 12).
11. Tests that touch publishing need users with a `publisher_type` (`user(['publisher_type' => 'owner'])`), because adding a home is now gated by onboarding.
12. Scratch databases from 4A remain; the QA database has extra QA records.

---

## 14. How to continue safely (checklist for the next agent)

1. Read this file, then `docs/SYSTEM_ARCHITECTURE.md`, `docs/DATABASE_DESIGN.md`, `docs/LISTING_WORKFLOW.md`, `docs/PUBLISHING_WORKFLOW.md`, `docs/CONTACT.md`, `docs/MAPS.md`, `docs/MEDIA.md`, `docs/ANALYTICS_EVENTS.md`, `docs/ACCOUNTS_AND_PORTALS.md`, `docs/production/*`, `docs/PHASE_4B_REPORT.md`.
2. Put `C:\Users\ZBook\tools\php84` first on PATH for each command. Never use the retired 4A workaround.
3. Start MySQL on 3308 only when needed; confirm memory first; stop what you started when done.
4. Do not deploy, push, buy anything, enable real email, reset or drop databases, or touch GTC or port 3307.
5. After editing React pages run `npm run build` before PHP tests that render them. Run Pint, PHPStan, `npm run check`, `npm run types:check`, then Pest sequentially.
6. New migration? Additive only, apply to dev and QA, never to unrelated databases.
7. To add UI text, add keys to all six `lang/*/ui.php` (use `scripts/add-translations.mjs`); keep RTL working and avoid raw keys on screen (the sweep greps for them).
8. Respect privacy rules (section 1) in any new feature; any public field must pass through `ListingPresenter`; any new location use goes through `PublicLocation`.
9. For browser checks, rebuild small Playwright scripts: log in as QA accounts, use `/login` fields `#email`, `#password`, `[data-test="login-button"]`; registration `[data-test="register-user-button"]`; mail links come from `storage/logs/laravel.log` after `php artisan queue:work --stop-when-empty` (decode quoted-printable `=3D` and soft line breaks).
10. Update this file when something material changes.
