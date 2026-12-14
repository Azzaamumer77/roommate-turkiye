# Deployment and migration procedure

Not yet exercised on a real server. Do it on staging first.

## Environments

| | Development | Staging | Production |
|---|---|---|---|
| Data | sample and QA | made up only | real |
| `APP_ENV` / `APP_PREVIEW` | local / true | staging / true | production / false |
| Access | this computer | password or IP list | public |
| Database, bucket, keys, mail | own | own | own |

Never copy the development, QA or test database to production. Never copy production data down to development.

Note: `migrate:fresh` and friends are blocked only when `APP_ENV=production`. Never run them on staging data you want to keep.

## One-time server setup

1. Create the database and a limited user:
   ```sql
   CREATE DATABASE roommate_turkiye_production CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
   CREATE USER 'roommate'@'10.%' IDENTIFIED BY '<long random password>';
   GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES ON roommate_turkiye_production.* TO 'roommate'@'10.%';
   ```
   (`DROP` and `ALTER` are needed for migrations; a second, migration-only user is better.) Use a separate read-only user for backups (`SELECT, SHOW VIEW, TRIGGER, LOCK TABLES`).
2. `.env` from `.env.production.example`, readable only by the application user. `php artisan key:generate`; store the key in a password manager.
3. Object storage: `composer require league/flysystem-aws-s3-v3` (commit it first).
4. Queue worker under systemd or supervisor: `php artisan queue:work --tries=5 --max-time=3600`.
5. Cron: `* * * * * cd /var/www/roommate && php artisan schedule:run`.
6. Web root is `public/`; only `storage/` and `bootstrap/cache/` writable.

## First installation

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force          # roles and reference data only, never SampleDataSeeder
php artisan optimize
```
Then register your own account in the browser, verify the email, and:
```bash
php artisan user:grant-role you@yourdomain super_admin
```
Turn on two-factor authentication, then `php artisan app:check-production` must pass.

## Every release

1. Tests green in CI on the exact commit; deployed to staging and checked.
2. **Back up first** ([how](BACKUP_AND_RECOVERY.md)) and confirm the file exists.
3. `php artisan migrate:status` and `php artisan migrate --pretend` — read what will change.
4. `php artisan down` if a migration changes existing data.
5. Deploy code, `composer install --no-dev`, build assets, `php artisan migrate --force`.
6. After role or permission changes: `php artisan db:seed --class=RoleSeeder --force`.
7. `php artisan optimize && php artisan queue:restart`, then `php artisan up`.
8. Smoke test: home, search, a listing with photos, login, admin, `/up`, one email.

## Rollback

- **Code only:** redeploy the previous release, `optimize`, `queue:restart`.
- **With a migration:** prefer a fix forward. `migrate:rollback` can destroy data written since the release; some earlier migrations remove tables. Use it only after reading the `down()` method and backing up.
- **Data damage:** restore the backup into a **new** database, verify, then point `DB_DATABASE` at it. Keep the damaged one until certain.

## Checklist

- [ ] `app:check-production` passes
- [ ] HTTPS, redirect, certificate renewal
- [ ] Worker running; `queue:failed` empty; cron running
- [ ] Email arrives, SPF/DKIM/DMARC pass
- [ ] Photo upload, display, deletion on the bucket; bucket not publicly listable
- [ ] Backup taken and restore tested on a separate server
- [ ] Uptime and error alerts reach a person
- [ ] Legal pages published
- [ ] No sample, QA or test accounts
