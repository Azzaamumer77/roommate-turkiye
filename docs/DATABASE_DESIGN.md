# Database Design

Status: **Phase 0 proposal, not final.** Items marked (?) depend on open questions. Database: MySQL 8.4, `utf8mb4`.

## Conventions
- `bigint` primary keys internally; a ULID `public_id` on anything that appears in a URL.
- Money: unsigned `bigint` in kuruş plus `currency CHAR(3)` (default `TRY`).
- Times stored in UTC, displayed in Europe/Istanbul.
- Foreign keys everywhere except high-volume analytics event tables (noted below).
- Soft deletes for listings and properties. Account deletion anonymizes personal data and keeps anonymous market history.

## Core relationships
```
provinces 1─* districts 1─* neighborhoods
universities 1─* campuses *─1 neighborhoods

users 1─1 profiles
users 1─* properties 1─* rooms 1─* beds
properties 1─1 property_locations
properties 1─* listings  (each offers: whole property | one room | one bed)
listings 1─* listing_price_history
listings 1─* listing_status_history
properties|rooms|listings 1─* media
properties 1─* occupancies *─0..1 users
occupancies 1─* consents
users *─* listings  (favorites)
```

## The central model: property, unit, listing
A **property** is a physical dwelling. **Rooms** and **beds** are its parts. A **listing** is an offer to rent one of them for a period. One property can have several listings at once (two rooms) and many over time.

The seven requested listing types mix several ideas, so they are stored as separate dimensions:

| Dimension | Values |
|---|---|
| `properties.kind` | apartment, studio, house, dormitory |
| `listings.scope` | entire, room, bed |
| `rooms.sharing` | private, shared |
| `listings.term` | long, temporary (?) |

"Private room" is `scope=room, sharing=private`; "bed space" is `scope=bed`. Filters and statistics stay consistent this way.

Integrity: `listings(property_id, room_id?, bed_id?)` uses composite foreign keys (`room_id, property_id` → `rooms`) so a listing cannot point to another property's room, plus a `CHECK` matching the filled columns to `scope`. A generated column with a unique index prevents two active listings for the same unit.

## Tables by module
**Identity:** `users`, `profiles` (gender optional, birth year), `user_verifications` (email, phone, university email), role and permission tables (spatie).

**Reference:** `provinces`, `districts`, `neighborhoods` (official codes, `search_name`), `universities`, `campuses` (point), `university_email_domains`, `nationalities` (ISO 3166-1), `languages`, `amenities`, `house_rule_types`.

**Property and listing:**
- `properties`: owner, kind, size, floor, building facts.
- `property_locations`: neighborhood, private street address, `point` (SRID 4326, spatial index), `public_point` (offset), `place_id`.
- `rooms`, `beds`, `property_amenities`, `property_house_rules`.
- `listings`: scope, term, status, title, description, rent, deposit, commission amount and payer, bills (included flags, estimated amount), gender preference (?), available from, minimum stay, EİDS or permit reference (?), published/expires timestamps.
- Key indexes: `(status, published_at)`, `(status, scope, rent_amount)`, and on location `(district_id, neighborhood_id)`.

**Media:** `media` (polymorphic), with processing and moderation status.

## Occupancy and privacy
- `occupancies`: property, room?, bed?, `user_id` nullable, move-in and move-out dates, status.
- `occupancy_invitations`: residents add **their own** university, nationality and languages. A lister cannot enter these about another person. A resident without an account counts only toward the total.
- `resident_attributes`: university, nationality (encrypted), languages, verification level.
- `consents`: subject, purpose, text version, granted at, withdrawn at. Append-only.
- `household_aggregates`: the only thing public pages read. Rebuilt by a job.

**Proposed publication rules (need approval):**
1. Count only residents who consented; show "based on N of M residents".
2. Show a breakdown only when at least 3 residents consented.
3. Show a named group only when it has at least 2 people; smaller ones become "Other".
4. If "Other" would hold exactly one person, hide the whole breakdown, since it could be worked out by subtraction.
5. Show counts only to the property page, never per room or bed; delay updates after a resident changes, so differences cannot be read off.

These rules mean "1 resident from Marmara University", as in the brief's example, would **not** be shown.

## Compatibility
- `questionnaire_versions`, `questions` (dimension, type), `question_options`.
- `answer_sets` (user, version), `answers`.
- `household_preferences` (lister's stated preferences).
- `scoring_profiles` (version, weights per dimension, deal-breakers).
- `compatibility_scores` cache (user, property, profile version, score, coverage, per-dimension breakdown). Invalidated when inputs change.

Candidate dimensions: sleep schedule, cleanliness, noise, guests, smoking, pets, shared spaces, study or work from home. Questions that reveal religion indirectly (alcohol, diet, prayer) are excluded unless legal review and product owner say otherwise. A score needs a minimum coverage; otherwise "not enough information". With a single resident, a breakdown would expose that person's answers, so only the total is shown.

## Engagement and moderation
`favorites`, `saved_searches`, `contact_requests` (?), `reports` (polymorphic), `moderation_actions`, `audit_logs`, `notifications`.

## Market intelligence
Historical statistics cannot be reconstructed later, so capture starts with the first listing.

- `listing_price_history`: append-only rent, deposit, commission at each change.
- `listing_status_history`: published, paused, rented, expired, removed.
- `market_daily_inventory`: active supply per area and unit type.
- `market_snapshots`: period, area level and id, unit type, sample size, median, mean, p25, p75, median deposit (in months), commission share.
- `demand_daily`: searches and views per area and university.
- `price_index` (?): official CPI, to show inflation-adjusted trends.

Rules: figures are **asking** rents; use medians; publish only above a minimum sample (proposed 10); one unit counts once per period even if relisted; exclude removed-for-fraud listings and outliers. History stores area ids as they were at the time.

## Analytics (no foreign keys, by design)
`analytics_visitors`, `analytics_sessions` (source, medium, campaign, device class), `analytics_events` (time, type, session, listing id, small JSON payload), `search_events` (filters, result count), `analytics_daily_rollups`.

These are high volume and pruned by date. MySQL partitioned tables cannot have foreign keys, so omitting them now keeps partitioning possible.
