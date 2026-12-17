#!/bin/sh
set -eu

: "${APP_KEY:?Set APP_KEY in Railway Variables.}"
: "${RAILWAY_VOLUME_MOUNT_PATH:?Attach a Railway volume for SQLite before starting SEWA.}"

export APP_ENV=production APP_DEBUG=false SESSION_SECURE_COOKIE=true
export LOG_CHANNEL=stderr LOG_LEVEL="${LOG_LEVEL:-info}"
export DB_CONNECTION=sqlite DB_DATABASE="$RAILWAY_VOLUME_MOUNT_PATH/database.sqlite"
unset DB_URL

if [ -z "${APP_URL:-}" ] && [ -n "${RAILWAY_PUBLIC_DOMAIN:-}" ]; then
    export APP_URL="https://$RAILWAY_PUBLIC_DOMAIN"
fi

if [ ! -e "$DB_DATABASE" ]; then
    touch "$DB_DATABASE"
fi

php artisan config:clear
php artisan migrate --force --no-interaction

if [ -n "${SEWA_ADMIN_EMAIL:-}" ] || [ -n "${SEWA_ADMIN_PASSWORD:-}" ]; then
    php artisan sewa:provision-admin --no-interaction
fi
unset SEWA_ADMIN_PASSWORD

exec docker-php-entrypoint --config /Caddyfile --adapter caddyfile
