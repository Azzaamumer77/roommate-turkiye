# Changelog

## Phase 3C: open-source maps (2026-12-14)

### Added

- MapLibre maps: publisher pin picker, approximate area on listings, map view in search.
- Straight-line university distances; coordinates for 144 of 232 universities.

### Changed

- Public locations are now a stored grid-square point instead of rounded private coordinates.

### Removed

- The placeholder pin diagram in search.

## Phase 3B finalisation (2026-12-14)

### Changed

- All email is queued with retries and failed-job handling.

### Added

- Configurable inquiry and report retention with a cleanup command, off by default.

### Fixed

- A malformed saved-listings request caused a server error.

## Phase 3B: contact requests and notifications (2026-12-14)

### Added

- Contact form on listings, publisher inbox, replies and statuses.
- In-app notifications with a header bell; email for inquiries, replies and moderation results (log driver locally).
- Blocking, reporting people and suspending their messaging.

### Changed

- The preview-only contact form was replaced.

## Phase 3A: property photos (2026-12-14)

### Added

- Photo upload, cover, ordering and deletion, with WebP versions and private storage.
- Gallery with full-size view; covers in search cards and management lists.

### Changed

- Real listings without photos show "No photos yet". Only sample records keep the illustrations.
- The empty amenities card no longer appears.

## Publisher-reported resident statistics (2026-12-14)

### Added

- "People Living Here" on the property form, with counts by university, nationality and language.
- Public display labelled as reported by the publisher, with complementary suppression of the total.

### Changed

- Home page privacy text no longer says resident information is consented.
- Saved resident rows keep the order they were entered in.

### Removed

- Individual resident records, consent and withdrawal, the publisher's resident screens, and the public gender split (it came from individual records).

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
