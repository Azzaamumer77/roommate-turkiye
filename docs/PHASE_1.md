# Phase 1: visual foundation

Completed 2026-12-13. Not deployed.

## Real versus preview
| Real (stored, enforced) | Preview (sample data or not saved) |
|---|---|
| Registration, login, password reset, 2FA, passkeys | Listings, households, compatibility scores |
| Profile: phone, language, publisher type | Publishing form (nothing is sent) |
| Staff roles and admin access control | Contact form (nothing is sent) |
| Admin user list (read only) | Favorites and recently viewed (this browser only) |
| Six languages, RTL, language URLs | Admin figures and analytics |
| Privacy suppression rule (applied to sample data) | Map (Google Maps not connected) |

Sample data lives only in `app/Domains/Preview` and `public/preview`. `APP_PREVIEW=true` shows the preview banner and blocks search indexing.

## Screens
- **Public:** home, search (list and map), listing details, saved and recently viewed, share and contact dialogs.
- **Account:** login, register, password screens, overview, profile, security, appearance, publishing steps.
- **Admin:** overview, users, listings, analytics, settings; publishers, properties, moderation, universities, nationalities, locations and market are placeholders.

## Design system
- Colours (`resources/css/app.css`): petrol primary, apricot highlight, warm off-white background; dark theme.
- Type: Inter (Latin, Cyrillic), Noto Sans Arabic, Noto Nastaliq Urdu, all self-hosted.
- Components (`resources/js/components/rm`): container, panel, field, select, textarea, chip, stat, bars, empty state, logo, language switcher, listing card, favorite button, match badge, map preview, share and contact dialogs.
- Layouts: public, account, admin, authentication.
- Use logical classes (`ms-`, `pe-`, `start-`, `end-`), not left and right.

## Structure
```
app/Domains/{Identity,Occupancy,Preview}
app/Http/Controllers/{Public,Account,Admin,Settings}
app/Support/{Locales,Seo}
resources/js/{pages/{public,account,admin,auth,settings},components/{rm,ui},layouts,lib,hooks,types}
lang/{tr,en,ur,ar,ru,es}
tests/{Arch,Feature,Feature/Phase1,Unit}
```

## Verification
- `php artisan test`: 85 tests passed.
- Pint, PHPStan, lint, TypeScript: clean. Client and SSR builds succeed.
- Headless Chrome, 264 page loads in six languages at 375, 768 and 1440 px: no horizontal overflow, script errors, raw keys or wrong direction. Signed-in screens at 375 and 1440 only. The audit and interaction scripts were temporary and are not in the repository.
- Ten interaction flows passed, including language switching, filters, RTL drawer, favorites, share and QR, publishing steps.

## Not verified
Real phones and Safari or Firefox; screen readers; the security settings page in the browser (it asks for the password again); SSR at runtime; the GitHub Actions workflow (no remote yet).

## Open issues
1. Translations were written by AI and need native review, especially Urdu, Arabic, Russian and Spanish.
2. PHP is 8.4.0, so Pest 4 is used and `intl`, JPEG and WebP are missing. Phase 2 media work needs a newer PHP.
3. The global nationality list and the Turkish location hierarchy are not loaded; search options come from the sample listings.
4. No PWA manifest or service worker yet.
5. Staff accounts are not yet forced to use two-factor authentication.
6. Some starter screens keep the kit's plain styling.
7. A saved link to a public page without a language prefix always opens in Turkish, by design.
