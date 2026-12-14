# Backup and recovery

## What, how often, how long

| Item | Frequency | Keep | Where |
|---|---|---|---|
| Database (full dump) | daily, and before every release | 14 daily, 8 weekly, 6 monthly | separate account and location |
| Database binary log (point in time) | continuous, if the host offers it | 7 days | with the host |
| Photos in object storage | versioning on; weekly copy to a second bucket | 30 days of old versions | second location |
| `.env`, `APP_KEY`, backup passphrase | on change | all current and previous | password manager, never beside the backups |
| Code and documents | every commit | — | Git remote |

Targets to confirm: lose at most 24 hours of data (minutes with binary logs); be back within 4 hours.

Deletion requests: erased data stays in backups until they expire. Say so in the privacy notice, and re-apply deletions after any restore.

## Scripts

- `scripts/ops/backup.sh` — `mysqldump` (consistent snapshot), gzip, AES-256 with a passphrase file, SHA-256 checksum; optionally archives a local photo folder.
- `scripts/ops/restore.sh <file> <new_database>` — verifies the checksum and **refuses an existing database**.

The checksum detects accidental damage, not deliberate tampering; keep the storage write-once or versioned. With object storage, photos are backed up by the provider features above, not by the script. Schedule with cron, copy off the server, and alert when a backup is missing or unusually small. Retention pruning is not automated yet.

## Recovery

1. Stop writes: `php artisan down`; stop the worker.
2. `BACKUP_PASSPHRASE_FILE=… scripts/ops/restore.sh backup.sql.gz.enc roommate_restored`
3. Check counts of users, properties, listings, inquiries; restore photos.
4. Point `.env` at the restored database, `php artisan optimize`, `migrate:status`.
5. Start worker, `php artisan up`, smoke test. Re-apply later deletion requests. Assess whether the incident is a personal data breach (KVKK notification is time limited).

## Restore test performed

15 December 2026, on this computer: QA database (read only) → encrypted dump → new database `roommate_turkiye_restore_test`. 48 tables matched by row count and checksum; a second restore into it was refused; 6 photo files matched byte for byte. Not tested: a real server, object storage, point-in-time recovery, a large database. Repeat on staging and then every quarter.
