# Infrastructure

Nothing here has been bought or created. Prices and product details must be checked with each provider; none are quoted as facts.

## Architecture (start small)

```
browser ──HTTPS──> Nginx + PHP-FPM 8.5 ──> MySQL 8.4 (same private network, not public)
                        │  queue worker (systemd/supervisor)     │
                        │  cron: schedule:run every minute       └─ encrypted backups ──> separate storage, another location
                        ├──> private S3-compatible bucket (photos)
                        ├──> transactional email provider
                        └──> error tracking and uptime monitoring
browser ──> map tile provider
```

One application server and one database is enough for a first launch. Add a managed database when the budget allows; it removes the most risk.

## Server specifications (estimate, not load tested)

| Environment | CPU | RAM | Disk |
|---|---|---|---|
| Staging (app and database together) | 2 vCPU | 4 GB | 40 GB SSD |
| Production application | 2–4 vCPU | 4–8 GB | 60 GB SSD |
| Production database (if separate) | 2 vCPU | 4–8 GB | 50 GB SSD, growing |

Software: Ubuntu LTS, Nginx, PHP 8.5 FPM with `pdo_mysql`, `mbstring`, `intl`, `gd` (JPEG, PNG, WebP), `curl`, `zip`, `fileinfo`, OPcache; MySQL 8.4; Node only where assets are built. Photo uploads need `upload_max_filesize` and `post_max_size` of at least 10 MB. Photos: about 0.5 MB per photo with variants; 1,000 listings with 8 photos ≈ 4 GB.

## Hosting region

Turkey is preferred: lower latency and no cross-border transfer for what stays there.

- A Turkish data-centre or cloud provider for server, database and storage keeps the main data in the country. Verify data-centre location, backup location, support, and whether their object storage is S3 compatible and physically in Turkey.
- AWS has an Istanbul Local Zone, with limited services; it is not a full region ([AWS announcement](https://aws.amazon.com/blogs/infrastructure-sustainability/now-open-aws-local-zones-in-istanbul-turkiye/)).
- Any provider outside Turkey (hosting, email, error tracking, maps) is likely a transfer abroad under KVKK Article 9, which needs a lawful mechanism such as the Board's [standard contracts](https://kvkk.gov.tr/Icerik/7991/Standard-Contracts), notified within five business days of signature. Lawyer to confirm.

## Provider requirements

**Email:** SMTP or API; SPF, DKIM, DMARC on your domain; bounce and complaint handling; delivery in six languages incl. RTL; data processing agreement; known data location.

**Object storage:** S3 compatible; private bucket; encryption at rest; versioning or soft delete; access key limited to one bucket; separate buckets for staging and production.

**Error tracking and monitoring:** uptime check on `/up`; alerts for errors, failed jobs (`queue:failed`), queue backlog, disk, certificate expiry and missed backups. Do not send request bodies or personal data to a third party. At the start, daily log files plus an uptime monitor are acceptable.

**Domain and TLS:** own domain, automatic certificate renewal, HTTP redirected to HTTPS.

## Maps

MapLibre stays. The application takes any style or tile address (`MAP_STYLE_URL` / `MAP_TILE_URL`).

- **OpenFreeMap** (used in development): free and without keys, but offered without a service guarantee. Read its current terms before relying on it; its terms were not re-verified in this phase.
- **MapTiler, Stadia Maps:** commercial plans with keys restricted by domain. Their free tiers are for non-commercial use ([MapTiler plans](https://maptiler.com/cloud/plans), [Stadia pricing](https://stadiamaps.com/pricing/)).
- **Self-hosted vector tiles** (for example a Turkey extract in Protomaps format on your own storage): no third party sees visitors' map requests; more work to set up and update.
- Do not use the public OpenStreetMap tile servers as the production source.

Exact home positions are never sent to the map. University positions: 144 of 232 passed automated checks only; see [the list](../UNIVERSITY_COORDINATES.md). Keep `MAP_UNIVERSITY_DISTANCES=false` in production until reviewed. External Google Maps direction links stay for now; they send the approximate point to Google when clicked.
