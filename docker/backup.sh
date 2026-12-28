#!/bin/sh
# Saves the database to backups/. Copy that folder to another machine or drive.
set -eu
cd "$(dirname "$0")/.."
umask 077
mkdir -p backups
file="backups/skumar-tailor-$(date +%Y-%m-%d_%H%M%S).sql"
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump -u"$MYSQL_USER" --single-transaction --no-tablespaces "$MYSQL_DATABASE"' > "$file.part"
tail -n 1 "$file.part" | grep -q 'Dump completed' || { echo "Backup failed: $file.part is incomplete." >&2; exit 1; }
mv "$file.part" "$file"
gzip "$file"
echo "Saved $file.gz"
