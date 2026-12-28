#!/bin/sh
# Replaces the database with a backup. Usage: ./docker/restore.sh backups/FILE.sql.gz
set -eu
backup=$(realpath "${1:?Give the backup file to restore}")
cd "$(dirname "$0")/.."
gzip -t "$backup"
printf 'This replaces everything in the database with %s. Type "yes" to continue: ' "$(basename "$backup")"
read -r answer
[ "$answer" = "yes" ] || { echo "Nothing was changed."; exit 1; }

docker compose up -d --wait db
echo "Saving the current data first, in case you need it back."
./docker/backup.sh
docker compose stop web app
trap 'echo "Restore failed and the app is stopped. Run this again with the copy saved just above." >&2' EXIT
# Start from an empty database, so tables added since the backup do not get in the way.
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot -e "DROP DATABASE \`$MYSQL_DATABASE\`; CREATE DATABASE \`$MYSQL_DATABASE\`"'
gzip -dc "$backup" | docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"'
docker compose up -d --wait
trap - EXIT
echo "Restored."
