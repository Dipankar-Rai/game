#!/bin/sh
set -e

export PORT="${PORT:-10000}"
export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"

# Render generates 32 random bytes in base64; Laravel expects the "base64:" prefix.
case "$APP_KEY" in
    base64:*) ;;
    ?*) export APP_KEY="base64:$APP_KEY" ;;
    *) echo "APP_KEY is not set" >&2; exit 1 ;;
esac

[ -f database/database.sqlite ] || touch database/database.sqlite

php artisan migrate --force --no-interaction
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache database

echo "Listen $PORT" > /etc/apache2/ports.conf
exec apache2-foreground
