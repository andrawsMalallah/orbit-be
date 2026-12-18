FROM composer:2 AS vendor

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_MEMORY_LIMIT=-1 \
    COMPOSER_PROCESS_TIMEOUT=0

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-scripts \
    --prefer-dist \
    --no-interaction \
    --ignore-platform-reqs

COPY . .

RUN composer dump-autoload --no-dev --no-scripts --optimize --classmap-authoritative

# Pinned, so a new build never changes the PHP version by surprise.
FROM php:8.4.28-fpm-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx \
    libpq-dev \
    libzip-dev \
    libgmp-dev \
    && docker-php-ext-install \
        bcmath \
        gmp \
        opcache \
        pcntl \
        pdo_pgsql \
        zip \
    && rm -rf /var/lib/apt/lists/*

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-orbit.ini"
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zzz-orbit.conf

WORKDIR /var/www/html

COPY --from=vendor /app /var/www/html

# The server runs as www-data, not root, and can only write to the folders listed here.
RUN chmod +x docker/entrypoint.sh \
    && mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && ln -sfn /var/www/html/storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# CF-Connecting-IP is set by Cloudflare, which sits in front of every Render service.
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    CLIENT_IP_HEADER=CF-Connecting-IP

USER www-data

EXPOSE 8000

# The PHP image uses a different signal by default. Render sends this one.
STOPSIGNAL SIGTERM

HEALTHCHECK CMD curl -fsS "http://localhost:${PORT:-8000}/up" || exit 1

ENTRYPOINT ["docker/entrypoint.sh"]
