# syntax=docker/dockerfile:1
FROM serversideup/php:8.5-fpm-nginx AS base
USER root
RUN install-php-extensions gd intl exif bcmath
WORKDIR /var/www/html

FROM base AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist
COPY . .
RUN composer dump-autoload --no-dev --no-scripts --optimize

FROM node:22-trixie-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
# Tailwind scans the pagination views that ship with Laravel.
COPY --from=vendor /var/www/html/vendor ./vendor
ARG VITE_REVERB_APP_KEY VITE_REVERB_HOST VITE_REVERB_PORT=443 VITE_REVERB_SCHEME=https
# Echo throws on every page when the key is missing from the bundle.
RUN test -n "$VITE_REVERB_APP_KEY" && npm run build

FROM base
COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
ARG REVISION=dev
RUN echo "$REVISION" > public/revision.txt \
    && mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && ln -sfn ../storage/app/public public/storage \
    && APP_KEY=base64:MDAwMDAwMDAwMDAwMDAwMDAwMDAwMDAwMDAwMDAwMDA= php artisan package:discover \
    && chown -R www-data:www-data storage bootstrap/cache
# Everything else stays owned by root, so the web process cannot rewrite the code.
USER www-data
