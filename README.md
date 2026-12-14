# RoomMate Türkiye

_Find the Right Home. Find the Right People._

Laravel 13 · Inertia 3 · React 19 · TypeScript · Tailwind 4 · MySQL 8.4 · Pest · PHP 8.5

**Status: Phase 1 (interface preview).** Listings are sample data. Accounts, profiles, language preference and staff roles are real. See [docs/PHASE_1.md](docs/PHASE_1.md).

## Run it on this Windows machine

The project uses its own MySQL instance on port 3308, so other local databases are not touched. In one terminal:

```powershell
& "C:\Program Files\MySQL\MySQL Server 8.4\bin\mysqld.exe" --no-defaults --datadir="$env:USERPROFILE\tools\mysql-dev-roommate" --port=3308 --bind-address=127.0.0.1 --mysqlx=OFF --console
```

In a second terminal, from the project folder (the first line selects PHP 8.5 for that window only):

```powershell
. .\scripts\env.ps1
php artisan migrate --seed
npm run build
php artisan serve --port=8011
```

Open http://127.0.0.1:8011. For live reload, run `npm run dev` in a third terminal.

This development MySQL has no root password and listens only on this computer. Do not use it for real data.

## Fresh setup elsewhere

Create the databases `roommate_turkiye` and `roommate_turkiye_test`, copy `.env.example` to `.env`, set the `DB_*` values, then run `composer setup` and `php artisan db:seed`.

## Make yourself an administrator

Register in the browser, verify the email (with `MAIL_MAILER=log` the link is in `storage/logs/laravel.log`), then:

```powershell
php artisan user:grant-role you@example.com super_admin
```

## Checks

```powershell
composer ci:check
```

Windows note: if Pint fails with a `phar` error mentioning another folder, PHP's shared opcode cache is stale; run `php -d opcache.enable_cli=0 vendor/bin/pint`.

## Translations

Interface strings are in `lang/{tr,en,ur,ar,ru,es}/ui.php`. Add every key to all six; tests fail otherwise.

## Phase 2 documents

[Environment](docs/ENVIRONMENT.md) · [Data sources](docs/DATA_SOURCES.md) · [Database](docs/DATABASE_DESIGN.md) · [Properties](docs/PROPERTY_WORKFLOW.md) · [Listings](docs/LISTING_WORKFLOW.md) · [Publishing](docs/PUBLISHING_WORKFLOW.md) · [Analytics](docs/ANALYTICS_EVENTS.md) · [Photos](docs/MEDIA.md) · [Contact and email](docs/CONTACT.md) · [Maps](docs/MAPS.md) · [Changelog](CHANGELOG.md)
