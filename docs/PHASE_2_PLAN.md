# Phase 2 implementation plan

Authorised 2026-12-14. One module at a time: migrate, test, commit, then the next. The Phase 1 design, languages and authentication stay as they are.

| # | Module | Done when |
|---|---|---|
| 0 | Environment: PHP 8.5 for this project, Pest 5, patched dependencies | existing tests pass |
| 1 | Data source research (`DATA_SOURCES.md`) | licences recorded, fallback chosen |
| 2 | Reference data: locations, universities, nationalities, languages, types, amenities, house rules, import history | cascading selectors and admin screens work |
| 3 | Properties, rooms, beds | ownership policies and capacity rules tested |
| 4 | Listings, publishing workflow, reports, status and price history, bed claims | two live offers cannot cover one bed |
| 5 | Event tracking | real events stored apart from business tables |
| 6 | Publisher screens | create, edit, submit, publish, pause from the browser |
| 7 | Public pages on the database | search, filters and details use real records |
| 8 | Admin screens: properties, listings, publishers, moderation, universities, locations | search, filter, approve, reject, suspend, archive |
| 9 | Occupancy, consent, suppression (minimum group 3) | aggregates never expose a small group |
| 10 | Remove the preview module, documentation, full checks | completion report |

## Design decisions
- **Listing statuses:** draft, submitted, approved, published, rejected, paused, rented, expired. Admin suspension and archiving are separate flags, so they do not lose the status.
- **Publishing:** approval does not publish; the publisher then publishes. Editing the text or unit of an approved or published listing sends it back to review. Price changes stay live and are recorded.
- **Double booking:** each published or paused listing claims the units it covers (bed, else room, else property) in a table with a unique key, so the database refuses a second claim.
- **Money:** `DECIMAL(12,2)` with currency `TRY`.
- **Residents:** occupancy records carry no name. Only consented records count towards aggregates.
- **Events:** no IP address is stored.
- **Sample records:** created through the real tables, marked `is_sample`, and labelled on screen.
- **Photos:** uploads are Phase 3. Listings show placeholder illustrations.

## Databases
Migrations only add to the development database on port 3308. The test database `roommate_turkiye_test`, which holds nothing but test records, is wiped by every test run. No other database is touched.
