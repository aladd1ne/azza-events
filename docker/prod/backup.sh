#!/bin/sh
# Saves the database and the photos, and keeps the last 14 backups.
set -eu

cd "$(dirname "$0")/../.."
umask 077
mkdir -p backups
name="backups/azza-$(date +%Y%m%d-%H%M%S)"
prod() { docker compose -f compose.prod.yaml --env-file .env.prod.local "$@"; }

prod exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump --single-transaction --no-tablespaces -u"$MYSQL_USER" "$MYSQL_DATABASE"' > "$name.sql"
prod exec -T php tar -C public/uploads -czf - . > "$name-photos.tar.gz"
gzip "$name.sql"

ls -1t backups/azza-*.sql.gz | tail -n +15 | xargs -r rm --
ls -1t backups/azza-*-photos.tar.gz | tail -n +15 | xargs -r rm --
echo "Saved $name.sql.gz and $name-photos.tar.gz"
