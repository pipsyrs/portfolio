#!/bin/sh
# Prepares Laravel and starts the web server. Database tasks (migrate/seed) are run
# separately against the external database, e.g. php artisan migrate --force.
set -eu
cd /app

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is empty. Run: php artisan key:generate --show, then put it in .env" >&2
    exit 1
fi

if [ "${APP_ENV:-}" = "production" ] && [ "${APP_DEBUG:-false}" = "true" ]; then
    echo "WARNING: APP_DEBUG=true in production exposes stack traces and config. Set APP_DEBUG=false in .env" >&2
fi

php artisan package:discover --no-interaction >/dev/null
php artisan optimize --no-interaction

# Fill translations missing for content saved before DeepL was set up; in the background, so the site starts at once.
if [ -n "${DEEPL_APIKEY:-}" ]; then
    php artisan content:translate --no-interaction || echo "content:translate failed; it runs again at the next start" >&2 &
fi

exec "$@"
