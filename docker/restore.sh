#!/bin/sh
# Replaces the database with a backup. Usage: ./docker/restore.sh backups/FILE.sql.gz
set -eu
backup=$(realpath "${1:?Give the backup file to restore}")
cd "$(dirname "$0")/.."
gzip -t "$backup"
printf 'This replaces everything in the database with %s. Type "yes" to continue: ' "$(basename "$backup")"
read -r answer
[ "$answer" = "yes" ] || { echo "Nothing was changed."; exit 1; }
docker compose stop web app
gzip -dc "$backup" | docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"'
docker compose up -d --wait
echo "Restored."
