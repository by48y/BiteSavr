#!/bin/sh
set -eu

if [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

# Render generates a base64-encoded 256-bit value. Laravel expects the prefix
# so that it decodes the value to the 32-byte key used by AES-256-CBC.
case "${APP_KEY:-}" in
    base64:*) ;;
    '') export APP_KEY="$(php artisan key:generate --show)" ;;
    *) export APP_KEY="base64:$APP_KEY" ;;
esac

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache database
chmod -R ug+rwX storage bootstrap/cache database

php artisan migrate --force
APP_ENV=local \
DEMO_PASSWORD="$(php -r 'echo bin2hex(random_bytes(32));')" \
DEMO_PRODUCT_TTL_HOURS=8760 \
php artisan db:seed --force
php artisan schedule:work --no-interaction >/proc/1/fd/1 2>&1 &

exec apache2-foreground
