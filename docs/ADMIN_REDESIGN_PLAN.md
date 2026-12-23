# Admin redesign: audit and design plan (Stage 1, 2026-12-16)

No code has been changed for the redesign. The reference screenshots did not
arrive with the brief, so nothing here is based on them.

## Page inventory

| Route | Component | Today |
|---|---|---|
| /admin | admin/overview | 6 number cards, recent status changes, newest accounts |
| /admin/users | admin/users | invite form, search, table, role select |
| /admin/publishers, /properties, /listings, /moderation, /inquiries | admin/records (one component) | list with badges, search, status filter, row actions, previous/next |
| /admin/locations, /universities, /nationalities, /reference/{kind} | admin/reference | tabs, search, add, translations, activate, import history |
| /admin/analytics | admin/analytics | totals and filter bars for 30 days |
| /admin/activity | admin/activity | table without headings |
| /admin/settings | admin/settings | read-only rules |
| /admin/market | admin/planned | placeholder, not in the menu |

Links such as View, Edit and Open thread lead to public or publisher pages.
Those are outside the admin layout and would not be restyled.

## Layout today

- `layouts/admin-layout.tsx`: flat white sidebar, groups already filtered by
  permission, sideways-scrolling menu on phones, thin header.
- Pages use `components/rm/ui.tsx` (Panel, Stat, Chip, EmptyState, Field, Select,
  Bars), which the public site and publisher portal also use.
- Moderation uses the browser's `prompt` and `confirm` boxes.
- Not present: sorting, row selection, bulk actions, chart library, admin
  breadcrumbs, loading skeletons. None will be invented as decoration.

## Design tokens (scoped to the admin)

| Token | Light value |
|---|---|
| Workspace | #f2f5fa |
| Card | #ffffff, border #e2e8f2, soft navy shadow, radius 12px |
| Sidebar | #0f1b3d, group labels #8fa0c8, text #dbe3f7 |
| Active item | #2b47a8 with an orange (#f28c28) edge marker |
| Primary | #2b47a8 |
| Success / warning / danger / neutral | #12805c / #b45309 / #c0362c / #5b6777 |
| Text | #17213a, secondary #5b6777 |
| Type | existing Inter and Arabic/Urdu fonts; 24px titles, 15px sections, 14px body |

Status colours: published green; approved teal; submitted amber; rejected and
suspended red; draft neutral; paused and rented blue-grey; expired orange-grey.

Scoping: variables are set on `<html data-area="admin">` while the admin layout
is mounted, so dialogs rendered outside the layout get them too. Public and
publisher pages stay as they are. Dark mode gets matching values.

## Navigation

Keep the existing groups and routes: Overview; People (users, publishers);
Market (properties, listings, moderation, inquiries); Reference data
(universities, nationalities, locations); System (analytics, activity,
settings). Counters only for listings awaiting review and open reports.
Profile and logout at the bottom. Collapsible to icons on desktop, drawer on
tablet and phone (on the right in Arabic and Urdu).

## Components

- New, admin only: sidebar, header, page heading, KPI card, status badge, data
  table, filter bar, pager, confirmation and reason dialog, small SVG charts.
- Updated: admin-layout and all eight admin pages; scoped rules in `app.css`;
  new strings in all six language files.

## Data

Already available: users, publishers, published, awaiting review, open reports,
registrations in 7 days, recent status changes, newest accounts.

Needs read-only queries added to `AdminController` (no migrations): property and
listing totals, rejected and expired counts, new inquiries, registrations per
day, listing status distribution, listings by accommodation type. Each must
respect the viewer's permissions. Sidebar counters need one shared value on
admin requests only.

## Risks

- Restyling shared components directly would change the public site.
- Replacing `prompt`/`confirm` touches moderation actions; reason and
  confirmation must still be required.
- Extra counts add queries to admin pages and need measuring.
- New translations will be machine-written and need native review.
- Earlier performance and logout changes are not committed, so the redesign
  will be mixed with them.
