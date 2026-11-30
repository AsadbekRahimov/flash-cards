FROM node:26-alpine AS frontend

WORKDIR /build

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

WORKDIR /build/resources/twa

COPY resources/twa/package.json resources/twa/package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY resources/twa ./
RUN npm run build

FROM php:8.5-fpm-alpine AS app

ARG UID=1000
ARG PHPREDIS_VERSION=6.3.0
ARG GID=1000

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_MEMORY_LIMIT=-1

# pdo, mbstring and OPcache are compiled into the official PHP 8.5 image (OPcache cannot even be built as an
# extension any more), so only what is really missing is built here.
# postgresql18-client: pg_dump of spatie/laravel-backup must not be older than the PostgreSQL 18 server.
RUN apk add --no-cache \
        bash curl icu-dev libzip-dev postgresql-dev postgresql18-client tini \
        freetype-dev libpng-dev libjpeg-turbo-dev \
        linux-headers autoconf g++ make \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql bcmath intl pcntl zip gd \
    # PECL occasionally answers "No releases available": retry before failing the build.
    && for attempt in 1 2 3 4; do pecl install -f redis-${PHPREDIS_VERSION} && break; [ "$attempt" = 4 ] && exit 1; sleep $((attempt * 15)); done \
    && docker-php-ext-enable redis \
    && apk del autoconf g++ make linux-headers \
    && rm -rf /tmp/* /var/cache/apk/*

# A lost extension or a pg_dump of another major must break the build, not production.
RUN set -eu; \
    for ext in pdo_pgsql bcmath intl mbstring pcntl zip gd redis 'Zend OPcache'; do \
        php -m | grep -qix "$ext" || { echo "missing PHP extension: $ext" >&2; exit 1; }; \
    done; \
    # The share cards are JPEG drawn with FreeType (docs/36 §2б): GD without either must break the build.
    php -r 'exit(gd_info()["JPEG Support"] && gd_info()["FreeType Support"] ? 0 : 1);' || { echo "GD lacks JPEG or FreeType" >&2; exit 1; }
RUN pg_dump --version | grep -q ' 18\.' || { echo "pg_dump must be 18.x, got: $(pg_dump --version)" >&2; exit 1; }
# pdo_pgsql must be built against libpq >= 17: it then closes a named prepared statement with the protocol Close message
# (PQclosePrepared) that pgbouncer understands, instead of an SQL `DEALLOCATE` that pgbouncer forwards to a server
# connection which never prepared that name - an error, and inside a transaction an aborted one. The application sends
# unnamed statements by default (DB_DISABLE_PREPARES=true, config/database.php); this keeps the other setting safe too.
RUN set -eu; \
    libpq="$(php -i | sed -nE 's/^PostgreSQL\(libpq\) Version => ([0-9]+).*/\1/p' | head -n 1)"; \
    [ "${libpq:-0}" -ge 17 ] || { echo "pdo_pgsql must be built against libpq >= 17 (pgbouncer closes prepared statements by protocol), got libpq '${libpq:-?}'" >&2; exit 1; }

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/zz-lexiflow.ini /usr/local/etc/php/conf.d/zz-lexiflow.ini
# OPcache for the production image only (docs/19 C7; Dockerfile.dev does not have it): the code of the image never changes,
# a deploy recreates the container, so files are never revalidated.
COPY docker/php/opcache-prod.ini /usr/local/etc/php/conf.d/zz-opcache-prod.ini
# A lost OPcache setting must break the build, not production.
RUN set -eu; \
    info="$(php -i)"; \
    for setting in 'opcache.enable => On' 'opcache.validate_timestamps => Off' 'opcache.save_comments => On'; do \
        printf '%s\n' "$info" | grep -q "^$setting" || { echo "OPcache setting not applied: $setting" >&2; exit 1; }; \
    done

# php-fpm pool (prod image only): the image default is pm.max_children = 5, which saturates under load
# ("server reached pm.max_children"). The values come from the environment; these are the defaults, a
# PHP_FPM_* variable of the container (.env via compose env_file) overrides them. Sizing: docs/DEVOPS_GUIDE.md.
COPY docker/php/zz-lexiflow-pool.conf /usr/local/etc/php-fpm.d/zz-lexiflow-pool.conf
ENV PHP_FPM_PM=dynamic \
    PHP_FPM_MAX_CHILDREN=16 \
    PHP_FPM_START_SERVERS=4 \
    PHP_FPM_MIN_SPARE_SERVERS=2 \
    PHP_FPM_MAX_SPARE_SERVERS=6 \
    PHP_FPM_MAX_REQUESTS=500
# The surface of the application (App\Support\Surface, docs/DEVOPS_GUIDE.md «Две поверхности приложения»): `full` for every
# container of this image unless compose says otherwise - only the `app-api` service sets APP_SURFACE=api (TWA API alone,
# no Filament). Read from the process environment at bootstrap, so it is an ENV and not a config value; php-fpm passes it to
# its workers (the image sets `clear_env = no`), and `composer install` below runs full, as it must.
ENV APP_SURFACE=full
# A pool file that is not picked up must break the build, not production.
RUN set -eu; \
    conf="$(php-fpm -tt 2>&1)"; \
    for setting in 'clear_env = no' 'pm = dynamic' 'pm.max_children = 16' 'pm.start_servers = 4' 'pm.min_spare_servers = 2' 'pm.max_spare_servers = 6' 'pm.max_requests = 500'; do \
        printf '%s\n' "$conf" | grep -q "$setting\$" || { echo "php-fpm pool setting not applied: $setting" >&2; exit 1; }; \
    done

RUN addgroup -g "${GID}" app \
    && adduser -D -u "${UID}" -G app -s /bin/bash app

WORKDIR /var/www/html

COPY --chown=app:app . .
COPY --from=frontend --chown=app:app /build/public/build ./public/build
COPY --from=frontend --chown=app:app /build/public/twa ./public/twa

RUN mkdir -p \
        bootstrap/cache \
        storage/app/public/audio \
        storage/app/public/share-cards \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
    && chown -R app:app bootstrap/cache storage \
    && chmod +x docker/entrypoint.sh

USER app

RUN composer install \
        --no-dev \
        --prefer-dist \
        --no-interaction \
        --no-progress \
        --optimize-autoloader

# tini is PID 1: it reaps orphaned processes (the background tasks of the scheduler, `runInBackground()`), which otherwise pile
# up as zombies, and forwards signals to its only child. docker/entrypoint.sh ends with `exec "$@"`, so SIGTERM / SIGQUIT
# reach php-fpm / artisan. No -g: the signal goes to the main process only, not to its group. No `init: true` in compose.
RUN test -x /sbin/tini
ENTRYPOINT ["/sbin/tini", "--", "docker/entrypoint.sh"]
CMD ["php-fpm"]

HEALTHCHECK --interval=10s --timeout=5s --retries=6 \
    CMD php-fpm -t || exit 1

# The `app-api` container in php-fpm mode (APP_SERVER=fpm, the default): the very image of `app`, an alias stage with no layers
# of its own. It exists so that compose can name the stage after the mode (`target: app-${APP_SERVER:-fpm}`,
# `image: lexiflow/app-${APP_SERVER:-fpm}`); deploy.sh builds it always, so going back from Octane needs no build.
FROM app AS app-fpm

# The `app-api` container in Octane mode (APP_SERVER=octane; docs/21_OCTANE_READINESS.md §3.2, docs/DEVOPS_GUIDE.md §0): the
# same application on FrankenPHP (worker mode), api surface only - this image never serves the panels. The PHP extensions are
# built the way the `app` stage builds them (keep both in step); the code and vendor/ come from `app` (composer runs once).
# FrankenPHP's PHP is ZTS, hence its own build of the extensions; PHP 8.5 in both images.
FROM dunglas/frankenphp:1-php8.5-alpine AS app-octane

ARG UID=1000
ARG PHPREDIS_VERSION=6.3.0
ARG GID=1000

RUN apk add --no-cache \
        bash curl icu-dev libzip-dev postgresql-dev postgresql18-client tini \
        freetype-dev libpng-dev libjpeg-turbo-dev \
        linux-headers autoconf g++ make \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql bcmath intl pcntl zip gd \
    # PECL occasionally answers "No releases available": retry before failing the build.
    && for attempt in 1 2 3 4; do pecl install -f redis-${PHPREDIS_VERSION} && break; [ "$attempt" = 4 ] && exit 1; sleep $((attempt * 15)); done \
    && docker-php-ext-enable redis \
    && apk del autoconf g++ make linux-headers \
    && rm -rf /tmp/* /var/cache/apk/*

RUN set -eu; \
    for ext in pdo_pgsql bcmath intl mbstring pcntl zip gd redis 'Zend OPcache'; do \
        php -m | grep -qix "$ext" || { echo "missing PHP extension: $ext" >&2; exit 1; }; \
    done; \
    php -r 'exit(gd_info()["JPEG Support"] && gd_info()["FreeType Support"] ? 0 : 1);' || { echo "GD lacks JPEG or FreeType" >&2; exit 1; }; \
    test -x "$(command -v frankenphp)" || { echo "frankenphp binary not found" >&2; exit 1; }
RUN pg_dump --version | grep -q ' 18\.' || { echo "pg_dump must be 18.x, got: $(pg_dump --version)" >&2; exit 1; }
RUN set -eu; \
    libpq="$(php -i | sed -nE 's/^PostgreSQL\(libpq\) Version => ([0-9]+).*/\1/p' | head -n 1)"; \
    [ "${libpq:-0}" -ge 17 ] || { echo "pdo_pgsql must be built against libpq >= 17 (pgbouncer closes prepared statements by protocol), got libpq '${libpq:-?}'" >&2; exit 1; }

COPY docker/php/zz-lexiflow.ini /usr/local/etc/php/conf.d/zz-lexiflow.ini
COPY docker/php/opcache-prod.ini /usr/local/etc/php/conf.d/zz-opcache-prod.ini
RUN set -eu; \
    info="$(php -i)"; \
    for setting in 'opcache.enable => On' 'opcache.validate_timestamps => Off' 'opcache.save_comments => On'; do \
        printf '%s\n' "$info" | grep -q "^$setting" || { echo "OPcache setting not applied: $setting" >&2; exit 1; }; \
    done

# This image is the api surface alone (no php-fpm, no pool file). Read from the process environment at bootstrap, like in `app`.
ENV APP_SURFACE=api

RUN addgroup -g "${GID}" app \
    && adduser -D -u "${UID}" -G app -s /bin/bash app

# Caddy inside FrankenPHP writes its autosaved config and data under XDG_*; the image default (/config, /data) belongs to root.
ENV HOME=/home/app \
    XDG_CONFIG_HOME=/home/app/.config \
    XDG_DATA_HOME=/home/app/.local/share
RUN mkdir -p "$XDG_CONFIG_HOME" "$XDG_DATA_HOME" && chown -R app:app /home/app

WORKDIR /var/www/html

COPY --from=app --chown=app:app /var/www/html /var/www/html

USER app

# Octane writes public/frankenphp-worker.php at start when it is missing (the stub that requires vendor/laravel/octane's
# worker); laid down here, the start does not depend on a writable code tree. It is not tracked by git and nginx never serves it.
RUN cp vendor/laravel/octane/src/Commands/stubs/frankenphp-worker.php public/frankenphp-worker.php \
    && chmod +x docker/entrypoint.sh docker/octane-start.sh

# tini as PID 1, as in the `app` stage.
RUN test -x /sbin/tini
ENTRYPOINT ["/sbin/tini", "--", "docker/entrypoint.sh"]
CMD ["docker/octane-start.sh"]

# Behind nginx only: TLS and compression are nginx's, the port is not published.
EXPOSE 8000

# /up answers from a live worker, not only from a live process.
HEALTHCHECK --interval=10s --timeout=5s --retries=6 \
    CMD curl -fsS http://127.0.0.1:8000/up >/dev/null || exit 1

# pgbouncer in front of PostgreSQL (docker-compose.prod.yml, docs/DEVOPS_GUIDE.md §0 «pgbouncer и постоянные соединения»):
# the same publisher as the other images (Alpine), the package of the distribution. postgresql18-client: pg_isready for the
# healthcheck and psql for the console (SHOW POOLS). Configuration is generated at start from the environment.
FROM alpine:3.24 AS pgbouncer

RUN apk add --no-cache pgbouncer postgresql18-client \
    && rm -rf /var/cache/apk/*

# Protocol-level prepared statements in transaction mode need pgbouncer >= 1.21: a too old package breaks the build.
RUN set -eu; \
    v="$(pgbouncer --version | sed -nE 's/.* ([0-9]+)\.([0-9]+)(\.[0-9]+)?.*/\1 \2/p')"; \
    set -- $v; \
    { [ "${1:-0}" -gt 1 ] || { [ "${1:-0}" -eq 1 ] && [ "${2:-0}" -ge 21 ]; }; } \
        || { echo "pgbouncer >= 1.21 is required, got: $(pgbouncer --version)" >&2; exit 1; }

COPY docker/pgbouncer/entrypoint.sh /usr/local/bin/lexiflow-pgbouncer-entrypoint
RUN chmod +x /usr/local/bin/lexiflow-pgbouncer-entrypoint \
    && (getent passwd pgbouncer >/dev/null || adduser -S -D -H -s /sbin/nologin pgbouncer) \
    && mkdir -p /etc/pgbouncer \
    && chown pgbouncer /etc/pgbouncer \
    && chmod 700 /etc/pgbouncer

USER pgbouncer

EXPOSE 5432

ENTRYPOINT ["/usr/local/bin/lexiflow-pgbouncer-entrypoint"]
CMD ["pgbouncer", "/etc/pgbouncer/pgbouncer.ini"]

HEALTHCHECK --interval=10s --timeout=5s --retries=5 \
    CMD pg_isready -h 127.0.0.1 -p 5432 -U "$DB_USERNAME" -d "$DB_DATABASE" || exit 1

FROM nginx:1.30-alpine AS nginx

COPY --from=app /var/www/html/public /var/www/html/public
COPY docker/nginx-entrypoint.sh /usr/local/bin/lexiflow-nginx-entrypoint

# snippets-generated: written by the entrypoint (root) at start, included by prod.conf (not a bind mount: snippets/ is read-only).
RUN chmod +x /usr/local/bin/lexiflow-nginx-entrypoint && mkdir -p /etc/nginx/snippets-generated

# worker_connections: the image's nginx.conf says 1024 per worker; with keep-alive clients, the upstream pool to Octane and the
# short polls of the battle that is the first ceiling to hit (audit 2026-11-10 §2). The build fails if the line is not there.
RUN sed -i 's/^\([[:space:]]*worker_connections[[:space:]]\+\)1024;/\14096;/' /etc/nginx/nginx.conf \
    && grep -Eq '^[[:space:]]*worker_connections[[:space:]]+4096;' /etc/nginx/nginx.conf

ENTRYPOINT ["/usr/local/bin/lexiflow-nginx-entrypoint"]

# Coolify (docker-compose.coolify.yml): nginx behind Traefik (coolify-proxy terminates TLS), config baked into the image
# instead of bind-mounted. The entrypoint renders /etc/nginx/prod.conf.template, so coolify.conf goes there.
FROM nginx AS nginx-coolify

COPY docker/nginx/coolify.conf /etc/nginx/prod.conf.template
COPY docker/nginx/snippets /etc/nginx/snippets
COPY docker/nginx/cloudflare-ips.txt /etc/nginx/cloudflare-ips.txt
