# Contact Requests and Notifications

This is not a chat. A seeker asks one question about a listing; the publisher answers in writing or uses the phone number the seeker chose to share.

## Workflow
1. A signed-in seeker with a verified email chooses **Contact publisher** on a published listing.
2. They pick a subject, write 10 to 2000 characters, and may add a phone number and say it is on WhatsApp.
3. The publisher gets an in-app notification and an email, and sees the inquiry in the inbox (`/my/inbox`).
4. Opening it changes **New** to **Read**. The publisher can reply, mark it **Replied** or **New**, close it and reopen it.
5. The seeker is told about a reply and sees it under **Sent**. The seeker only ever sees Sent, Replied or Closed, so there are no read receipts. Seekers cannot answer a reply; they can send a new inquiry.

## Who can see what
| Person | Access |
|---|---|
| Seeker and publisher of the inquiry | Read it, block, report |
| Publisher | Also reply and change status |
| Admin, super admin | Read all (`/admin/inquiries`), for support |
| Moderator | Read an inquiry only once it has been reported |

Email addresses are never shown. A phone number appears only if the seeker typed it into that inquiry; numbers in profiles are not used.

## Spam and abuse
- Per sender: 5 inquiries in ten minutes, 20 a day, 2 a day about the same listing (`config/contact.php`). Submissions, replies and reports are also throttled per request.
- Control and text-direction override characters are removed. Messages are shown as plain text.
- **Block** stops contact in both directions between those two people, on all listings. Only the person who blocked can lift it.
- **Report** goes to the moderation page. Staff can suspend the reported account's messaging, and resolve or dismiss the report.

## Notifications
In the app for: new inquiry, reply, listing approved, rejected, suspended or restored, listing reported, user reported, and publisher verification or suspension. Reports go to staff, once per listing or inquiry. The bell shows the unread count; it updates when a page is opened, not live.

Email is sent for: new inquiry, reply, listing approved, rejected and suspended. It is written in the reader's language and contains a link, never the message text or a phone number. Templates are in `resources/views/mail`.

## Email queue
Every email, including verification and password reset, is queued in the database (`QUEUE_CONNECTION=database`; no Redis). The in-app notification is written at once, so a provider outage never blocks an inquiry or other action.

Each message is tried five times, waiting 1, 5, 15 and then 60 minutes, and then kept in `failed_jobs` (pruned after 30 days). Review with `php artisan queue:failed`; resend with `php artisan queue:retry all`.

**Locally, nothing is written to the log until a worker runs:** `php artisan queue:work`.

**Production needs:**
- A supervised long-running worker, restarted if it exits, for example `php artisan queue:work database --sleep=3 --tries=5 --timeout=60 --max-time=3600`.
- `php artisan queue:restart` on every deploy, so the worker loads the new code.
- The scheduler every minute (`php artisan schedule:run`).
- A correct `APP_URL` (the worker builds links from it) and the same `APP_KEY` as the web processes.
- Monitoring of failed jobs and of the queue's age.

## Retention
**Defaults are placeholders until a lawyer has reviewed them.**

| Data | Kept | Setting |
|---|---|---|
| Open inquiries (new, read, replied) and their replies | While not closed | none |
| Closed inquiries, replies, phone number, related notifications | 12 months after closing, then deleted | `CONTACT_RETENTION_MONTHS` |
| Resolved or dismissed user reports | 24 months after handling | `CONTACT_REPORT_RETENTION_MONTHS` (0 keeps them) |
| Open reports, and any inquiry that still has a report | Until the report is handled and expires | none |
| Listing reports and listing status history | Not deleted automatically | none |

Reports are separate from inquiries: if an account is deleted, its inquiries go but reports remain, without the link to the person. The free text a reporter wrote stays until the report expires.

Cleanup is **off by default**. `php artisan inquiries:cleanup` only counts; `--apply` deletes. Setting `CONTACT_RETENTION_ENABLED=true` runs it daily. Each real run is recorded in `retention_runs` with counts and record numbers, no personal data. Database backups keep deleted data until they expire; set their lifetime to match.

## Email configuration
Local development uses `MAIL_MAILER=log`: nothing is sent, and messages appear in `storage/logs/laravel.log` once the worker has run.

For production choose a transactional email service that offers SMTP, then:
1. Verify the sending domain and publish the SPF, DKIM and DMARC records it gives you.
2. Set in the server environment only, never in git: `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`.
3. Set `APP_URL` to the public address; links in emails use it.
4. Send a test inquiry between two accounts you own.

Account emails (verification, password reset) use the same settings.

## Deploying
Run `php artisan migrate`, then `php artisan db:seed --class=RoleSeeder` to add the support permission.

## Not built
- No email preferences or unsubscribe, no daily summary.
- No automatic spam detection or attachments. Inquiries never closed are never removed.
