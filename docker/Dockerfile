# syntax=docker/dockerfile:1

# ---------- 1. base: PHP-FPM plus ekstensi ----------
FROM php:8.2-fpm-alpine AS base
RUN docker-php-ext-install pdo_mysql bcmath opcache
WORKDIR /var/www/html

# ---------- 2. vendor: dependency PHP untuk production ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY src/composer.json src/composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-interaction \
    --ignore-platform-reqs
COPY src/ ./
RUN composer dump-autoload --optimize --no-dev --no-scripts

# ---------- 3. assets: build frontend (Vite) ----------
FROM node:22-alpine AS assets
WORKDIR /app
COPY src/package.json src/package-lock.json ./
RUN npm ci
COPY src/ ./
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ---------- 4. dev: untuk laptop ----------
FROM base AS dev
RUN apk add --no-cache git unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# Kode TIDAK dicopy. Folder proyek di-mount lewat compose.dev.yaml

# ---------- 5. app: PHP-FPM untuk production ----------
FROM base AS app
RUN { echo 'opcache.enable=1'; echo 'opcache.validate_timestamps=0'; } > /usr/local/etc/php/conf.d/99-opcache-prod.ini
COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && rm -f bootstrap/cache/*.php \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data

# ---------- 6. web: nginx untuk production ----------
FROM nginx:1.27-alpine AS web
COPY docker/nginx/prod.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
