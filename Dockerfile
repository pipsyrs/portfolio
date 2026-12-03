# syntax=docker/dockerfile:1

# ---- PHP dependencies ------------------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# ---- Frontend assets -------------------------------------------------------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build

# ---- Runtime: FrankenPHP (Caddy + PHP 8.4) --------------------------------
FROM dunglas/frankenphp:1-php8.4-alpine AS runtime

# The binary ships with CAP_NET_BIND_SERVICE; port 8000 doesn't need it, and file
# capabilities can't be exec'd under cap_drop: ALL + no-new-privileges.
RUN install-php-extensions pdo_mysql gd intl zip opcache bcmath exif pcntl \
    && apk add --no-cache --virtual .setcap libcap \
    && setcap -r /usr/local/bin/frankenphp \
    && apk del .setcap \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/app-entrypoint

WORKDIR /app
COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build

RUN addgroup -g 1000 app && adduser -D -u 1000 -G app app \
    && mkdir -p storage/app/public storage/app/private storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache /data/caddy /config/caddy \
    && ln -sfn ../storage/app/public public/storage \
    && chown -R app:app storage bootstrap/cache /data/caddy /config/caddy

ENV XDG_CONFIG_HOME=/config \
    XDG_DATA_HOME=/data

USER app
EXPOSE 8000

HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --start-interval=2s --retries=3 \
    CMD wget -qO- "http://127.0.0.1:${APP_PORT:-8000}/up" >/dev/null || exit 1

ENTRYPOINT ["app-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
