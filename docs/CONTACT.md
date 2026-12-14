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

## Email configuration
Local development uses `MAIL_MAILER=log`: nothing is sent, and messages appear in `storage/logs/laravel.log`.

For production choose a transactional email service that offers SMTP, then:
1. Verify the sending domain and publish the SPF, DKIM and DMARC records it gives you.
2. Set in the server environment only, never in git: `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`.
3. Set `APP_URL` to the public address; links in emails use it.
4. Send a test inquiry between two accounts you own.

Account emails (verification, password reset) use the same settings.

## Deploying
Run `php artisan migrate`, then `php artisan db:seed --class=RoleSeeder` to add the support permission.

## Not built
- Email is sent during the request. With a real provider, move it to a queue worker.
- No email preferences or unsubscribe, no daily summary.
- No automatic spam detection, attachments or deletion of old inquiries. Decide a retention period before launch.
