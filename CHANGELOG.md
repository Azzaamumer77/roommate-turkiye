# Changelog

## Phase 2 (2026-12-14)

### Added

- Reference data: provinces, districts, neighbourhoods, universities, nationalities, languages and coded lists, with import command and admin screens.
- Properties, rooms, beds and residents; listings with price and status history.
- Publisher screens, moderation workflow, listing reports, publisher verification and suspension.
- Analytics event recording and suppressed household statistics.
- Admin screens for listings, properties, publishers and moderation.

### Changed

- PHP 8.5 and Pest 5; dependency updates that clear the Composer security advisories.
- Public pages and search read the database. Minimum public group size is 3.
- Footer credits the data sources.

### Removed

- The preview publishing wizard, replaced by the real property and listing forms.
- The preview data module, replaced by database records and a labelled sample seeder.
- Compatibility scores, filter and sorting: they were invented numbers and return with the questionnaire.
