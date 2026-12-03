#!/bin/sh
# Prepares Laravel and starts the web server. Database tasks (migrate/seed) are run
# separately against the external database, e.g. php artisan migrate --force.
set -eu
cd /app

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is empty. Run: php artisan key:generate --show, then put it in .env" >&2
    exit 1
fi

php artisan package:discover --no-interaction >/dev/null
php artisan optimize --no-interaction

exec "$@"
