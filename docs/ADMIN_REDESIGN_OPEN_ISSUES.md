# Admin redesign: open issues

Recorded 2026-12-16. The redesign is not complete until the owner has reviewed the
screenshots in `docs/admin-redesign-screenshots/`. No application changes until then.

## For the next implementation stage (requested by the owner)

1. Custom permission-denied page (currently the Laravel default).
2. Loading skeletons.
3. Consistent styling for the admin View/Edit destinations.
4. Responsive listing action buttons.
5. RESOLVED (investigated 2026-12-18): the logout browser test's 7 remaining 'failures' are
   the address bar only. After logout, Back steps through entries whose address still reads
   /my/inbox or /my/listings, but the page shown is the public home page (title and heading
   checked); no private navigation, name, email or logout button is rendered. The browser then
   reaches /login. Refresh at that address redirects to /login; direct protected URLs
   (/dashboard, /my/*, /admin, /settings/profile, /notifications) all redirect to /login while
   signed out; switching A -> B in one browser shows nothing of A; B opening /admin gets 403.
   Protections unchanged: no-store on authenticated pages, encrypted history, history cleared at
   logout. The test's 'stayed at <path>' check is cosmetic and is kept only as a note.
6. Lint does not run: resolved (lint runs).

## Noticed while reviewing the screenshots (awaiting the owner's decision)

- Moderation, Open reports: the Status column shows a dash on every row, and the first
  column heading repeats the section title.
- Moderation: report dates are shown as `2026-12-13`, unlike other dates.
- Urdu, phone: labels sit very tight against card edges and chart bars; check for clipping.
- Urdu and other phone layouts: the dashboard is very long.
- Listings: three red buttons on every row are visually heavy.

## Also open

- PRE-PRODUCTION REQUIREMENT: all new and machine-written translations (Turkish, Arabic, Urdu,
  Russian, Spanish, including the dashboard keys added in this stage) must be reviewed by native
  speakers before launch. This is separate from the dashboard approval.

## About the screenshots

`4-moderation.png` was captured before the last change to the empty-queue message, so it
still reads "No listings match these filters".
