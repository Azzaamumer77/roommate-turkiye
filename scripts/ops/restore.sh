#!/usr/bin/env bash
# Restores one encrypted database backup into a NEW database. Refuses to touch an existing one.
#   restore.sh <backup.sql.gz.enc> <new_database_name>
#   BACKUP_PASSPHRASE_FILE (required)   MYSQL_DEFAULTS_FILE (optional)
set -euo pipefail
file=${1:?backup file}
target=${2:?new database name}
: "${BACKUP_PASSPHRASE_FILE:?}"
[[ "$target" =~ ^[a-z0-9_]+$ ]] || { echo "invalid database name" >&2; exit 1; }
opts=()
[ -n "${MYSQL_DEFAULTS_FILE:-}" ] && opts+=("--defaults-extra-file=$MYSQL_DEFAULTS_FILE")
sql() { "${MYSQL:-mysql}" "${opts[@]}" ${MYSQL_ARGS:-} "$@"; }

(cd "$(dirname "$file")" && sha256sum -c "$(basename "$file").sha256" >/dev/null)
if [ -n "$(sql -N -e "SHOW DATABASES LIKE '${target//_/\\_}'")" ]; then
    echo "database $target already exists; restore only into a new one" >&2
    exit 1
fi
sql -e "CREATE DATABASE \`$target\` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"
openssl enc -d -aes-256-cbc -pbkdf2 -iter 600000 -pass "file:$BACKUP_PASSPHRASE_FILE" -in "$file" | gunzip | sql "$target"
echo "restored into $target"
