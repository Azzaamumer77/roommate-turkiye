#!/usr/bin/env bash
# Encrypted backup of the database and locally stored photos.
# Settings come from the environment; nothing is written into this file.
#   DB_DATABASE (required)   MYSQL_DEFAULTS_FILE  client options file holding host, user, password
#   BACKUP_DIR  (required)   BACKUP_PASSPHRASE_FILE (required)   MEDIA_DIR (optional)
set -euo pipefail
: "${DB_DATABASE:?}" "${BACKUP_DIR:?}" "${BACKUP_PASSPHRASE_FILE:?}"
umask 077
mkdir -p "$BACKUP_DIR"
stamp=$(date -u +%Y%m%dT%H%M%SZ)
encrypt() { openssl enc -aes-256-cbc -pbkdf2 -iter 600000 -salt -pass "file:$BACKUP_PASSPHRASE_FILE"; }
opts=()
[ -n "${MYSQL_DEFAULTS_FILE:-}" ] && opts+=("--defaults-extra-file=$MYSQL_DEFAULTS_FILE")

db="$BACKUP_DIR/$DB_DATABASE-$stamp.sql.gz.enc"
"${MYSQLDUMP:-mysqldump}" "${opts[@]}" ${MYSQL_ARGS:-} --single-transaction --quick --routines --triggers \
    --no-tablespaces --set-gtid-purged=OFF "$DB_DATABASE" | gzip | encrypt > "$db.partial"
mv "$db.partial" "$db"
made=("$db")

if [ -n "${MEDIA_DIR:-}" ]; then
    media="$BACKUP_DIR/media-$stamp.tar.gz.enc"
    tar -C "$MEDIA_DIR" -czf - . | encrypt > "$media.partial"
    mv "$media.partial" "$media"
    made+=("$media")
fi

for file in "${made[@]}"; do
    (cd "$BACKUP_DIR" && sha256sum "$(basename "$file")" > "$(basename "$file").sha256")
    echo "written $file"
done
