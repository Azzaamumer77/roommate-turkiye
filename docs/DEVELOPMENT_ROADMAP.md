# Development Roadmap

Status: **Phases 1 and 2 complete; Phase 3A (photos) and 3B (contact, notifications) done; 3C (maps) done; Phase 4 not started** (2026-12-14)

| Phase | Content | Depends on |
|---|---|---|
| 0 | Architecture | done |
| 1 | Foundation, six languages, design system, public, account and admin interface | done, see PHASE_1.md |
| 2 | Reference data (locations, universities, nationalities), properties and listings, publishing, moderation, event and price-history capture | 1, newer PHP, dataset sources |
| 3 | Media pipeline, open-source maps (MapLibre), database search, favorites, contact requests, sharing | done except production storage, email and tile providers |
| 4 | Resident invitations and consent: dropped. Publisher-reported counts were built instead. University verification not planned | |
| 5 | Lifestyle questionnaire and compatibility | 4 |
| 6 | Analytics dashboards and market statistics | 2 history |
| Launch gate | Company, legal review, notices, security review, backups | before any public launch |

PWA basics can be added in phase 3.

## Open decisions
1. Retention periods (legal review), and the production email, storage and map tile providers.
2. Privacy thresholds: currently 3 consenting residents and groups of 2, configurable.
3. Hosting provider, region and media storage.
4. Source and licence for location and university data.
