# Technical Decisions, Environment and Risks

Checked 2026-12-13. Status of every decision: **proposed**.

## 1. Environment
| Item | Found | Assessment |
|---|---|---|
| OS | Windows 11 Pro, 15.6 GB RAM, 109 GB free | Fine |
| PHP | 8.4.0 (herd-lite) | Old patch release; **no `intl`; GD has no JPEG or WebP** (verified with `function_exists`); no `imagick` |
| php.ini | 2 lines; upload 2 MB, post 8 MB, memory 128 MB | Must be raised for media |
| Composer | 2.8.12 | Works |
| Laravel installer | 5.32.0 | Latest is 5.33.0 |
| Node / npm | 24.19.0 / 11.17.0 | Fine |
| MySQL | 8.4.9, service running | Fine. Login and databases not checked (no credentials) |
| Git | 2.55.0 | `user.name` and `user.email` not set globally; folder is not a repository |
| FFmpeg | 9.1 | Fine for video work |
| Redis server | Not found (PHP `redis` extension is present) | Not needed yet |
| Docker, WSL, GitHub CLI | Not installed | `gh` useful for GitHub |

**Fix before phase 1:** install a full PHP 8.5 build with `intl`, `gd` (JPEG, WebP) or `imagick`, `exif`, `pdo_mysql`, `zip`. Laravel Herd or the official windows.php.net build are candidates; verify the extensions after installing.

## 2. Decisions
**Phase 1 changes:** tests use **Pest 4** (PHPUnit 12) because Pest 5 needs PHP 8.4.1+ and 8.4.0 is installed. Portable PHP 8.5.13 is in `%USERPROFILE%\\tools\\php85` but needs a newer Visual C++ runtime (`winget upgrade Microsoft.VCRedist.2015+.x64`, administrator). Listing paths are `/ilanlar` and `/ilan/{slug}-{id}`, with a `/{locale}` prefix for languages other than Turkish.

| # | Decision | Reason |
|---|---|---|
| 1 | Laravel 13 (13.46.0) | Current major; PHP 8.3+; security fixes to 17 March 2028 |
| 2 | PHP 8.5 locally and in production | 8.4 leaves active support on 31 Dec 2026. 8.6 (Nov 2026) is too new |
| 3 | Official React starter kit: Inertia 3, React 19, Tailwind 4, shadcn/ui, Fortify | Matches the brief; includes email verification and 2FA |
| 4 | Keep TypeScript 5.x as the kit pins it | TypeScript 7 is released, but `typescript-eslint` 8.75 supports only below 6.1 |
| 5 | Pest 5.4, replacing the kit's PHPUnit 12 constraint | Pest 5 needs PHP 8.4+ and PHPUnit 13 |
| 6 | MySQL 8.4; tests run on MySQL, not SQLite | Spatial columns and checks differ |
| 7 | Database queue and cache first; Redis in production when measured | Fewer moving parts |
| 8 | No Horizon until a Linux server with Redis exists | Needs `ext-pcntl` and `ext-posix`, unavailable on Windows |
| 9 | Own module folders under `app/Domains`, no module package | No extra dependency |
| 10 | Admin built in Inertia/React | One UI stack (open question 13) |
| 11 | MySQL search behind an interface | Enough at launch volume |
| 12 | Linux production server | SSR, workers, FFmpeg |

## 3. Dependencies (latest stable on registries today)
**At scaffold:** laravel/framework 13.46.0, inertiajs/inertia-laravel 3.8.0, laravel/fortify 1.45.0, React 19.3.1, @inertiajs/react 3.11.0, Tailwind 4.3.5, shadcn 4.24.1, Pest 5.4.0, Larastan 3.16.0, Pint 1.32.3.

**When the feature arrives:**
| Package | Version | For |
|---|---|---|
| spatie/laravel-permission | 8.6.1 | Staff roles |
| spatie/laravel-medialibrary | 11.23.17 (pulls spatie/image, PHP 8.4+, `exif`) | Media |
| @vis.gl/react-google-maps | 1.10.2 | Maps |
| @googlemaps/markerclusterer | 2.6.2 | Map search |
| vite-plugin-pwa | 2.0.0 | PWA |
| pest-plugin-browser | 5.3.0 | Browser tests |
| Scout, Reverb, Horizon, Pulse, Socialite | current | Only if needed |

The starter kit's `main` branch aliases `vite` to `@voidzero-dev/vite-plus-core` and uses `vite-plus` 1.8.0. Stock Vite is 8.4.2. Spike in phase 1: build, SSR, PWA plugin, shadcn CLI.

## 4. Risks
| Risk | Level | Response |
|---|---|---|
| **EİDS.** Online rental listings need e-Devlet authorization verification (reported since 1 Jan 2025). Whether room, bed and roommate ads are covered is **unconfirmed** | Critical | Legal opinion and Ministry confirmation before phase 3 |
| **Short lets.** Stays of 100 days or less need a permit (Law 7464); platforms have duties | Critical | Exclude short stays at first |
| **KVKK.** Resident data, analytics, cross-border transfer. Since June 2024 explicit consent is no longer a general basis for transfers abroad; standard contracts must be notified within 5 business days | Critical | Data map, notices, consents, VERBİS check, transfer contracts with each foreign processor |
| Re-identification in small households | High | Suppression rules, aggregate-only reads, tests |
| Discrimination through nationality or gender display | High | No scoring or ranking use; no nationality filter; legal review |
| Scams and fake listings | High | Verification, pre-moderation, reports, warnings |
| Intermediary platform duties (Laws 5651, 6563), agent commission rules | High | Legal review. Not researched here |
| Deposit above three months' rent (Code of Obligations art. 342) | Medium | Validate and warn |
| Cold start: too few listings for statistics or scores | High | Sample thresholds; focus on a few university areas first |
| Maps cost or key abuse | Medium | Restricted keys, quotas, alerts, lazy loading |
| Coordinate storage against Google terms | Medium | Legal check; keep hierarchy independent |
| Media cost and video processing load | Medium | Limits, queues, CDN |
| Vite+ alias in starter kit | Medium | Phase 1 spike; pin versions |
| Local Windows differs from Linux production | Medium | CI on Linux |
| Reference data accuracy and license | Medium | Record source and license; admin editing |
| High TL inflation distorting trends | Medium | Show period and sample; consider CPI adjustment |

## 5. Sources and confidence
Legal items come mostly from law-firm and news summaries, **not official texts**, and are not legal advice. Commission rules, private dormitory licensing and cookie guidance were not confirmed.

- https://laravel.com/docs/13.x/releases
- https://laravel.com/docs/13.x/starter-kits
- https://github.com/laravel/react-starter-kit
- https://www.php.net/supported-versions.php
- https://repo.packagist.org and https://registry.npmjs.org (versions)
- https://cloud.google.com/maps-platform/terms/maps-service-terms
- https://developers.google.com/maps/documentation/places/web-service/policies
- https://www.esenyelpartners.com/cross-border-data-transfer-under-kvkk/
- https://dtbhukuk.com/en/short-term-rental-permit-turkey
- https://bosphoruslaw.com/en/insights/airbnb-turkey-short-term-rental-permit-letting-your-flat/
- https://afyon.ticaret.gov.tr/haberler/elektronik-ilan-dogrulama-sistemi-eids-nedir-nasil-kullanilir
