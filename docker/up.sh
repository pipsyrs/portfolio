#!/bin/sh
# Builds and starts the container, waits until it is healthy, then prints where to open it.
set -eu
cd "$(dirname "$0")/.."

env_value() { sed -n "s/^$1=//p" .env 2>/dev/null | tail -n 1 | tr -d "\"'"; }
NAME=$(env_value APP_NAME)
URL=$(env_value APP_URL)
PORT=${APP_PORT:-$(env_value APP_PORT)}
PORT=${PORT:-8000}

if ! docker compose up -d --build --wait --wait-timeout 120 --remove-orphans; then
    printf "\n✗ %s\n" "${NAME:-App} failed to start. Last logs:" >&2
    docker compose logs --tail 30 >&2
    exit 1
fi

printf "\n✓ %s\n" "${NAME:-App} is built and running"
echo "  Local     http://localhost:${PORT}"
[ -n "$URL" ] && echo "  APP_URL   ${URL}"
echo "  Logs      docker compose logs -f"
