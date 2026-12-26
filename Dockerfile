FROM composer:2 AS composer

FROM php:8.6.1-fpm AS base

ARG UID=1000
ARG GID=1000

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libjpeg62-turbo-dev libonig-dev libpng-dev libwebp-dev libzip-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" exif gd intl mbstring pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/php/app.ini /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /var/www/html

# Development: the code is mounted from the host.
FROM base AS dev

# Match the host user so files created in the container stay editable on the host.
RUN groupmod -o -g "${GID}" www-data \
    && usermod -o -u "${UID}" -g www-data -d /home/app -s /bin/bash www-data \
    && mkdir -p /home/app \
    && chown www-data:www-data /home/app /var/www/html

ENV HOME=/home/app

USER www-data

# Production: the code is part of the image, owned by root so that the application cannot rewrite itself.
FROM base AS prod

ENV APP_ENV=prod APP_DEBUG=0 COMPOSER_ALLOW_SUPERUSER=1

COPY docker/prod/php.ini /usr/local/etc/php/conf.d/zz-prod.ini
COPY docker/prod/fpm.conf /usr/local/etc/php-fpm.d/zz-prod.conf
COPY docker/prod/entrypoint.sh /usr/local/bin/app-entrypoint

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative \
    && php bin/console importmap:install \
    && php bin/console assets:install public \
    && php bin/console asset-map:compile \
    && php bin/console cache:warmup \
    && mkdir -p public/uploads/events var/share \
    && chown -R www-data:www-data var public/uploads

USER www-data
ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm"]

# Production web server: HTTPS, static files, and everything else handed to PHP.
FROM caddy:2-alpine AS web

COPY docker/prod/Caddyfile /etc/caddy/Caddyfile
COPY --from=prod /var/www/html/public /var/www/html/public
