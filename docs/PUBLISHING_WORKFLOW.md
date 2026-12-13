# Publishing and Moderation

## Statuses
| From | To |
|---|---|
| Draft | Submitted |
| Submitted | Approved, Rejected, Draft |
| Approved | Published, Rejected, Submitted, Draft |
| Published | Paused, Rented, Expired, Rejected, Submitted |
| Paused | Published, Rented, Expired, Rejected, Submitted |
| Rejected, Expired | Submitted |
| Rented | (final) |

`ListingWorkflow` is the only code that changes status, and every change is written to `listing_status_history`.

## Who does what
- Publisher: submit, publish an approved listing, pause, resume, mark rented, withdraw.
- Moderator and above: approve, reject (a reason is required and shown to the publisher), suspend, lift a suspension, resolve reports, verify or suspend publishers. Nobody moderates their own listing or account.
- Suspension hides the listing and frees its units. After it is lifted the publisher publishes again.
- Archive removes a listing from use and keeps its history.

## Reports
Anyone can report a public listing (fraud, wrong information, discrimination, unavailable, other), at most 5 times in 10 minutes. Open reports appear at `/admin/moderation`.

## Publisher verification
Staff can mark a publisher verified. It is only required if `LISTING_REQUIRE_VERIFIED_PUBLISHER=true`; it is off by default because the verification process has not been decided. No publisher category is treated as legally exempt from anything.
