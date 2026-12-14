# Data retention policy (DRAFT, for legal review)

| Data | Proposed | Built today |
|---|---|---|
| Account | until deleted | deletion in Settings (verified email needed) |
| Closed inquiries | 12 months after closing | `inquiries:cleanup`, off until enabled |
| Inquiries never closed | [12 months inactive] | not built |
| Inquiries with reports | 24 months | covered by cleanup |
| Reports, moderation records | [period] | kept indefinitely |
| Listings, price and status history | [period after archive] | kept indefinitely |
| Analytics events | [13 months] | kept indefinitely |
| Server logs | [30 days; longer where Law 5651 requires] | daily log setting in template |
| Failed jobs | 7 days | verify `queue:prune-failed` settings |
| Backups | up to 6 months | see backup plan |

## Account deletion today

- **Never published:** the account, their inquiries and replies, notifications, blocks, sessions are deleted; reports and events lose the link to the person.
- **Publisher:** the same, and listings and properties are archived with title, description, address, position and resident figures removed, photos deleted, and the account anonymised. Price and status history remain without personal details. Moderation reports about the account are kept.
- Deleting a conversation removes it for the other party too. Counsel to confirm this is acceptable.
