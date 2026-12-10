#!/bin/sh
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
  echo "ERRORE: APP_KEY non impostata (genera con: php artisan key:generate --show)" >&2
  exit 1
fi
if [ "$APP_ENV" = "production" ] && [ "$APP_DEBUG" = "true" ]; then
  echo "ERRORE: APP_DEBUG=true in produzione non è consentito" >&2
  exit 1
fi

php artisan storage:link --force || true
php artisan filament:assets --quiet
php artisan migrate --force
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
