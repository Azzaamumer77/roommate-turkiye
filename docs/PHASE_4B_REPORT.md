# Phase 4B report: portals and redesign

15 December 2026. Local only: nothing deployed or pushed.

## Admin portal: usable, with gaps

| Page | State |
|---|---|
| Overview | Real counts, recent listing activity, newest accounts |
| Users | Search; invite staff; change staff roles. No user suspension or deletion |
| Publishers | Verify, unverify, suspend, unsuspend |
| Properties | List, edit, archive |
| Listings | Approve, reject, suspend, unsuspend, archive, edit |
| Moderation | Review queue, listing reports, user reports, suspend messaging |
| Inquiries | Read-only support view |
| Universities, nationalities, locations, amenities, house rules | Create, translate, activate (nationalities: rename and activate) |
| Analytics | Real figures from recorded events |
| Activity log | New: successful admin changes |
| Settings | Read only. Rules are set in the server environment |

The planned "market" page is a placeholder and was taken out of the navigation.

## Publisher portal: usable

Working: registration, login, onboarding, property create and edit, rooms and beds, photos, resident figures, listing submit, publish, pause, rented and renew, inbox, notifications, profile, security, account deletion, and (new) removing a property. The dashboard shows counts from the publisher's own records.

Removing a property hides it and its listings; records are kept. There is no undo button.

## Registration and roles

See [Accounts and portals](ACCOUNTS_AND_PORTALS.md).

## Public site

- New colours taken from the logo (navy and orange), used as design tokens. Layout and branding are RoomMate's own.
- Homepage: header, photo hero with search, category cards, latest approved listings, locations from reference data, reasons, three steps, publisher call to action, footer.
- Search: redesigned cards, free-bed filter, loading state. Listing page: similar listings in the district.
- About, contact, help and publisher guidelines pages. Terms, privacy and cookie pages say they are not yet published.
- Listings without photos say so; the old sample illustrations are gone.

## Portals

Publisher and seeker account pages share one sidebar. The admin sidebar is grouped, has icons and shows only what the role may open.

## Changes to data

One new table, `admin_actions`, added to the development and QA databases. Nothing was reset or deleted by migration. The QA database now holds extra test accounts and listings from the browser runs.

## Testing

Run on **PHP 8.4.25**, not the project's PHP 8.5, which Windows still blocks. Real `intl` and image extensions, no bypasses (`C:\Users\ZBook\tools\php84`, a private copy of the installed PHP with Microsoft's runtime libraries).

Results are in "Final checks" at the end.

## Screenshots

In `storage/app/phase4b-screenshots/` (not committed). Full-page phone shots taller than 8,192 px repeat the top of the page; that is the capture tool, not the site.

## Remaining gaps

- PHP 8.5: run the CI workflow once the code is on a Git remote.
- Legal review: terms, privacy, cookies, who may advertise, EİDS.
- Category and hero photos are temporary CC0 stock (`public/images/site/CREDITS.md`), some not from Türkiye. Replace with your own.
- New translations need review by native speakers.
- No contact address or social links are configured (`SITE_*` variables).
- Real email, production storage and map provider are not set up.

## Next steps

1. Review the site and screenshots; replace photos and confirm wording.
2. Legal consultation.
3. Private Git remote and a green PHP 8.5 CI run.
4. Choose providers, then staging.

## Final checks

| Check | Result |
|---|---|
| Full test suite | 224 of 224 passed. After that, one change (a password reset now confirms the email address) and one test were added; the Phase 4 folder then passed (34 of 34). The full suite was not run again |
| PHPStan, Pint, lint, format, TypeScript | Pass on the final code |
| Production build | Succeeded on the final code |
| Browser journeys (seeker, publisher, admin, invited moderator) | 16 of 16 steps passed |
| Layout sweep: six languages, phone, tablet, laptop | 288 page views; no overflow, raw translation keys, broken images or wrong text direction |
| Script errors in that sweep | 18 entries (failed lazy script loads and a 409 on language change). 48 later loads of the affected public pages had no failures. A second sweep to find the cause was stopped by low memory, so **this is not fully explained** |
| Dependency audits | Not run again; no dependency was added or changed |

Not covered: a measured accessibility or contrast audit, real phones, and browsers other than Chrome.
