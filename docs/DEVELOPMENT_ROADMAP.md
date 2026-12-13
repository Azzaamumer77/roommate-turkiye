# Development Roadmap

Status: **Phase 0 draft, awaiting approval** (2026-12-13)

No dates yet; they depend on team size and the answers below.

| Phase | Content | Depends on | Done when |
|---|---|---|---|
| 0 | Architecture and decisions | — | These documents are approved |
| 1 | Environment fixes, Git, starter kit, module skeleton, tr/en, roles, CI, Vite+/PWA spike | 0 | Fresh clone installs; tests pass on MySQL |
| 2 | Locations, universities, nationalities, languages; admin editing | 1, data sources | Datasets seeded with recorded source and license |
| 3 | Properties, rooms, beds, listings, media, maps, publishing, moderation, reports, price and status history | 2, legal answers on listing verification | A verified user can publish; a moderator can approve or reject |
| 4 | Public search, map search, listing pages, SSR and SEO, favorites, contact, sharing, consent banner, basic event capture | 3 | Guest can find, open and share a listing |
| **Launch gate** | Legal review, privacy notices, security review, backups, monitoring | 4 | Public MVP |
| 5 | Resident invitations, consent, university verification, aggregates | 3, approved privacy rules | Aggregates pass suppression tests |
| 6 | Questionnaire, scoring, explanations | 5 | Scores are reproducible and explained |
| 7 | Admin analytics dashboards, live visitors, campaigns, journeys | 4 | Figures reconcile with raw events |
| 8 | Market statistics and public market pages | 3 history, enough listings | Published only above minimum sample |
| 9 | PWA polish, push, performance, external search if needed | 4 | Measured targets met |

Phases 5 and 6 can move before launch if the differentiators must be present on day one. That delays launch and is question 8.

**Why this order:** resident statistics and compatibility need properties and users first. Event and price capture start in phases 3 and 4 because history cannot be backfilled.

**Parallel track from now:** legal counsel, reference data licensing, hosting choice, Google Cloud account.

## Questions requiring approval
1. **Legal entity and counsel.** Who is the data controller, and is a Turkish lawyer available before phase 3?
2. **Who may publish?** Owners, current tenants looking for a flatmate, real estate agencies, dormitory operators? This drives the EİDS obligation.
3. **Temporary accommodation.** Recommended: only stays over 100 days at first, because shorter lets need a permit under Law 7464.
4. **Resident statistics.** Approve the thresholds in DATABASE_DESIGN.md? Should nationality be searchable as a filter (recommended: no)?
5. **Gender preference.** Allowed as a stated preference and filter, subject to legal review?
6. **Contact method.** In-app messaging, contact request form, or revealing phone/WhatsApp to logged-in users (recommended for MVP: contact request plus optional phone reveal)?
7. **Languages.** Turkish and English at launch (recommended)? Others?
8. **MVP scope.** Launch after phase 4 (recommended) or include resident statistics and compatibility?
9. **Revenue.** Free, paid listings, featured listings, agency subscriptions?
10. **"City" versus "province".** Recommended: province → district → neighborhood, with "city" meaning province.
11. **Hosting and data location.** In Turkey or abroad? Budget for hosting, storage and Maps?
12. **Names and brand.** Is "RoomMate Türkiye" final, with a domain and trademark check done?
13. **Admin UI.** Inertia/React like the rest (recommended), or Filament for faster delivery with a second UI stack?
14. **Minimum age.** Recommended: 18.
15. **Team and target date**, if any.
