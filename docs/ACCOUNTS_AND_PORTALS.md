# Accounts, roles and portals

State at the end of Phase 4B.

## How a person joins

Public registration (`/register`): name, email, password and confirmation, preferred language, and why they are joining (look for accommodation, or publish a place). Publishers also choose a publisher type. A verification email follows; the account area needs a verified address. Login is at `/login`; forgotten passwords use `/forgot-password`.

| Who | Journey |
|---|---|
| Seeker or student | Register ("looking for accommodation") → confirm email → search → save → contact → replies in `/my/inbox` |
| Existing tenant offering a room or bed | Register ("publish") with **Tenant / student** → confirm email → add the home at `/publish` → rooms and beds → photos → resident figures → listing → submit → staff review → publish |
| Property owner | As above with **Property owner** |
| Authorised estate agent | As above with **Authorised estate agent** |
| Dormitory or accommodation provider | As above with **Dormitory / accommodation provider** |
| Administrator or moderator | No public registration. Invited from Admin → Users, sets a password from the emailed link (which also confirms the address), then logs in |

A seeker can become a publisher later: **List your property** asks for the publisher type and an optional phone (`/my/onboarding`).

The publisher type is self-declared. It is **not** proof that the person may lawfully advertise. Tenant subletting, EİDS identity checks and permits still need legal advice.

The first super administrator is created on the server: `php artisan user:grant-role someone@example.com super_admin`.

## Publisher type rules

All four types have the same abilities today. Two switches per type, set in the server environment:

| Variable | Default | Effect |
|---|---|---|
| `PUBLISHER_{OWNER,TENANT,AGENT,PROVIDER}_ENABLED` | true | The type can be chosen and can add homes |
| `PUBLISHER_{…}_VERIFY` | false | Its listings need a staff-verified publisher |

`LISTING_REQUIRE_VERIFIED_PUBLISHER=true` requires verification for everyone.

## Staff roles

| Ability | Super admin | Admin | Moderator | Analyst |
|---|---|---|---|---|
| Admin area | yes | yes | yes | yes |
| Publishers, properties, listings, moderation | yes | yes | yes | no |
| See user accounts | yes | yes | no | no |
| Invite staff and change roles | every role | moderator, analyst | no | no |
| Reference data | yes | yes | no | no |
| Analytics | yes | yes | no | yes |
| Support view of enquiries | yes | yes | no | no |
| Settings (read only) and activity log | yes | yes | no | no |

Nobody can change their own role. Staff two-factor authentication is off by default; `STAFF_REQUIRE_TWO_FACTOR=true` requires it.

## Activity log

Successful changes made under `/admin` are written to `admin_actions`: who, which action, which record, and the reason or role. Changes staff make on a publisher's own listing screens (`/my/...`) are not in this log; listing status changes are still in the listing history.

## Not built

- Suspending or deleting a user account from the admin area (publishing and messaging can be suspended).
- Editing settings in the browser.
- A moderator tool for removing single photos.
