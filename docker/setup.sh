#!/bin/sh
# Writes .env with new random secrets. An existing .env is never changed.
set -eu
cd "$(dirname "$0")/.."

if [ -f .env ]; then
    echo ".env already exists, so it was left as it is."
    exit 0
fi

secret() { od -An -tx1 -N24 /dev/urandom | tr -d ' \n'; }
umask 077
sed -e "s|^APP_KEY=.*|APP_KEY=base64:$(head -c 32 /dev/urandom | base64)|" \
    -e "s|^DB_PASSWORD=.*|DB_PASSWORD=$(secret)|" \
    -e "s|^DB_ROOT_PASSWORD=.*|DB_ROOT_PASSWORD=$(secret)|" \
    .env.example > .env
echo "Created .env. Keep it safe: without it the database cannot be opened."
