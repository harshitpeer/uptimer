# syntax=docker/dockerfile:1

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --no-scripts --optimize

FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install -j"$(nproc)" opcache pdo_mysql pdo_pgsql \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:8080>/; s#/var/www/html#/var/www/html/public#' /etc/apache2/sites-available/000-default.conf

COPY --from=vendor /app /var/www/html

# /data holds the SQLite database and .env, which keeps the app key.
RUN mkdir -p /data \
    && rm -f /var/www/html/.env \
    && ln -s /data/.env /var/www/html/.env \
    && chown -R www-data:www-data /data /var/www/html/storage /var/www/html/bootstrap/cache

COPY --chmod=755 <<'SH' /usr/local/bin/uptimer-start
#!/bin/sh
set -e
cd /var/www/html

[ -f /data/.env ] || (umask 077 && echo "APP_KEY=base64:$(head -c 32 /dev/urandom | base64)" > /data/.env)
[ "${DB_CONNECTION}" != "sqlite" ] || touch "${DB_DATABASE}"

php artisan package:discover --quiet
php artisan migrate --force

if [ -n "${UPTIMER_ADMIN_EMAIL}" ] && [ ! -f /data/.admin-created ]; then
    php artisan uptimer:admin --email="${UPTIMER_ADMIN_EMAIL}" --no-interaction
    touch /data/.admin-created
fi

# Checks run from here, so there is no cron to set up. Restart it if it stops.
(while true; do php artisan schedule:work > /dev/null || true; sleep 5; done) &

exec apache2-foreground
SH

ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr LOG_LEVEL=warning \
    DB_CONNECTION=sqlite DB_DATABASE=/data/uptimer.sqlite \
    UPTIMER_DOCKER=true

USER www-data
VOLUME /data
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=30s CMD ["php", "-r", "exit(@file_get_contents('http://127.0.0.1:8080/up') === false ? 1 : 0);"]
CMD ["uptimer-start"]
