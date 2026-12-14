# Security audit (code review, not a penetration test)

| Topic | Finding | Status |
|---|---|---|
| Authentication | Fortify; login 5/min per email and IP; strong password rule in production incl. breach check | Good |
| Registration and reset limits | None | **Fixed**: 5 per 10 min (reset submit 10) per IP |
| Email verification | Required for account, publishing and admin routes | Good |
| Account enumeration | Registration and forgot-password reveal existing emails | Open (Medium) |
| Authorization | Permission middleware on admin; policies for property, listing, inquiry; publishers cannot change others' records (tested) | Good |
| Staff accounts | Second factor optional | **Fixed**: required when `STAFF_REQUIRE_TWO_FACTOR=true` |
| Least privilege | Moderator saw publisher emails | **Fixed**. Support staff with `inquiries.support` can read conversations: restrict who gets it |
| CSRF | Laravel default on all state changes, including `/events` | Good |
| XSS | React escaping; one `dangerouslySetInnerHTML` renders the server's own 2FA QR code | Good. No script CSP yet (Medium) |
| SQL injection | Query builder; the one raw clause is parameterised; `LIKE` input escaped | Good |
| Uploads | Images only, size and count limits, re-encoded to WebP (drops metadata) | Good; not re-run in this phase |
| Private photos | Served only when the home has a visible listing, else owner or staff | Good. Shared caches may keep a withdrawn photo up to 1 hour |
| Coordinates | Exact position and address hidden; only a ~1 km grid centre is public | Good |
| Contact details | Seeker phone visible to the two parties and support; publisher contact not public | Good |
| Unpublished listings | Excluded by one visibility rule; 404 publicly | Good |
| Rate limiting | Inquiries, replies, reports, events, password change limited | Uploads and listing creation unlimited per minute (Low) |
| Headers | Missing | **Fixed**: frame, type, referrer, permissions, partial CSP, HSTS over HTTPS |
| Host header | Any host accepted | **Fixed** outside local and testing (`APP_URL` host) |
| Cookies | HttpOnly, SameSite=Lax | Set `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true` (template and check command do) |
| Secrets | `.env` not tracked; no key patterns found in history | Good |
| Debug mode | Example file has debug on for development | Check command fails if on |
| Database | Development uses `root` without password | Production needs a limited user ([Deployment](DEPLOYMENT.md)) |
| Account deletion | Publisher deletion broke on foreign keys | **Fixed** ([what happens](../legal/DATA_RETENTION_POLICY.md)) |
| Dependencies | npm audit: 0. Composer audit not run | Run `composer audit` in CI |

## Needs manual review

- Who receives each staff role; a procedure for removing it.
- Bucket policy (private, no public listing) once storage exists.
- Proxy setup: set `TRUSTED_PROXIES` to the real proxy only, or client addresses (and rate limits) can be spoofed.
- Log contents on the real server, and their retention.
- An independent penetration test before launch.

## Test results

15 December 2026, PHP 8.4.0 with a stand-in for `intl`: **184 of 203 passed** (8,688 assertions). The other 19 are all in `PhotoUploadTest` and failed because this PHP cannot create JPEG or WebP images. They last passed on PHP 8.5 before this phase; the changed photo-serving code has **not** been covered by them since.

> Update, Phase 4B: the full test suite, including the photo tests, has since passed on PHP 8.4.25 with real extensions. PHP 8.5 is still blocked. See [the Phase 4B report](../PHASE_4B_REPORT.md).
