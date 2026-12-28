#!/bin/sh
set -eu

if [ "$1" = "php-fpm" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    php artisan migrate --force
    # Adds missing roles and measurement fields; existing edits are kept.
    php artisan db:seed --force
    chown -R www-data:www-data storage bootstrap/cache
fi

exec "$@"
