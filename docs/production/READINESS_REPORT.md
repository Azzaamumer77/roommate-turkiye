# Production readiness report (Phase 4A, 15 December 2026)

**Verdict: not ready for real users.** The application works locally. Legal, infrastructure and a few product gaps block staging and launch.

Related documents: [Security](SECURITY_AUDIT.md) · [Performance](PERFORMANCE.md) · [Infrastructure](INFRASTRUCTURE.md) · [Deployment](DEPLOYMENT.md) · [Backup and recovery](BACKUP_AND_RECOVERY.md) · [Phase 4B plan](PHASE_4B_PLAN.md) · [Legal drafts](../legal/README.md)

Severity: **Critical** before staging or any public exposure · **High** before public launch · **Medium** soon · **Low** after launch.

## What was checked, and how far to trust it

| Check | Result |
|---|---|
| Automated tests | See "Test results". Run on PHP 8.4.0 with stand-ins, **not** on the project's PHP 8.5 |
| PHPStan, Pint | Pass (same PHP 8.4.0) |
| Frontend format, lint, types, build | Pass |
| Browser smoke test (QA database) | Public pages in six languages incl. RTL, and seeker, publisher and admin pages: pass |
| Backup and restore | Pass (48 tables identical by count and checksum, 6 media files identical) |
| npm dependency audit | 0 known vulnerabilities |
| Composer dependency audit | **Not run** (Composer is not usable here) |
| Penetration test, load test, native-speaker review, legal review | **Not done** |

### The development machine can no longer run PHP 8.5

Windows Smart App Control started blocking `php8.dll` of the project's PHP 8.5 during this phase. The security setting was not changed. Checks ran on another installed PHP (8.4.0), which lacks `intl` and JPEG/WebP support, with:

- a temporary test-only stand-in for `intl`, kept outside the project;
- the Composer version check temporarily lowered from 8.4.1 to 8.4.0, then restored.

So **photo upload and processing tests could not run**, and every result must be repeated on PHP 8.5 with the real extensions (the CI workflow does this once the code is on GitHub).

## Feature status

| Area | State |
|---|---|
| Public site, search, filters, listing pages | Works |
| Registration, login, reset, verification, 2FA, passkeys | Works. No acceptance of terms or privacy notice (High) |
| Publisher dashboard, properties, rooms, beds, resident statistics | Works |
| Photos | Works on local disk. S3 adapter not installed (Critical for staging with object storage) |
| Contact requests, inbox, notifications, queued email | Works with a queue worker. No real mail provider yet |
| Admin and moderation | Works. No moderator action log (High); "Market" section is a placeholder (Low); settings read only (Low) |
| Analytics | Now real recorded events only (was invented sample numbers) |
| Maps | Works with the development tile service only |
| Legal pages | None in the application (Critical) |
| Sample data | Blocked in production; `app:check-production` reports it |

## Fixed in this phase

- Security headers; host restriction outside local; optional trusted proxies.
- Rate limits on registration, forgot password and reset.
- Staff two-factor requirement (switch `STAFF_REQUIRE_TWO_FACTOR`).
- Account deletion failed or left data behind for publishers; it now erases or anonymises.
- Moderators no longer see publisher email addresses.
- Every page waited about 2 seconds for a rendering server that does not run.
- Unchanged public photos are answered with "not modified".
- University distances can be switched off, and are labelled as unverified.
- Real first-party analytics and dashboard.
- `php artisan app:check-production`, `.env.production.example`, backup and restore scripts.

## Blockers before staging (Critical)

1. A working PHP 8.5 environment and a full green test run, including photo tests.
2. Choose hosting, database, object storage and email providers (needs your approval and spend).
3. Install `league/flysystem-aws-s3-v3` if object storage is used, and test upload, serving and deletion against the bucket.
4. Staging must be closed to the public (password or IP allow list), with `APP_PREVIEW=true` and no real personal data.
5. GitHub: there is no remote; decide on a private repository so CI can run.

## Blockers before public launch

**Critical**
- **EİDS listing authorisation.** The Ministry of Trade requires listing platforms to verify identity and authority for sale and rental listings (rentals since 1 January 2025). The official FAQ names only the owner, close relatives or spouse, and authorised agencies as permitted advertisers. **Tenants looking for a flatmate, a core case of this product, are not mentioned.** Get legal advice before anything else; the answer may change the product. Source: [Afyon provincial trade directorate FAQ](https://afyon.ticaret.gov.tr/haberler/elektronik-ilan-dogrulama-sistemi-eids-nedir-nasil-kullanilir) (November 2024; check current text).
- Privacy notice, terms and cookie information reviewed by a lawyer and published in the application, with acceptance at registration.
- KVKK basis for processing, including nationality statistics, and for any transfer abroad (hosting, email, storage, maps).
- Production email, object storage, backups and monitoring working and tested.

**High**
- Short-term rentals: Law 7464 requires a permit for tourism rentals up to 100 days, with duties for platforms. The "temporary" type and one-month minimum stay need a legal decision.
- Confirm Law 5651 and Law 6563 duties (notices, takedown, traffic records, ETBİS registration) and VERBİS registration.
- Photos added to an already published listing appear without review, and moderators cannot delete photos.
- No record of who approved, rejected or suspended what (listing status history covers listing transitions only).
- A production map tile provider.
- Review of the 144 university positions, or keep `MAP_UNIVERSITY_DISTANCES=false`.
- Native review of the six languages, especially legal and safety texts.
- Independent security test.

**Medium**
- Registration and forgot-password reveal whether an email has an account.
- No sign-in block for abusive users (publishing and messaging can be suspended).
- People with unverified email cannot delete their account themselves.
- No retention period for analytics events, reports or logs.
- No script-restricting content security policy.
- Listing pages have no server-rendered content (titles and descriptions for search engines only).
- Analytics: no visitor identity across days, no traffic sources, simple bot filter.

**Low**
- Placeholder "Market" admin section; no email preferences; map labels in Arabic and Urdu need a shaping plugin; admin analytics shows filter keys untranslated; publisher report queues show at most 50 open items.

## Test results

Filled in from the last full run, see the end of [Security audit](SECURITY_AUDIT.md#test-results).

> Update, Phase 4B: the full test suite, including the photo tests, has since passed on PHP 8.4.25 with real extensions. PHP 8.5 is still blocked. See [the Phase 4B report](../PHASE_4B_REPORT.md).
