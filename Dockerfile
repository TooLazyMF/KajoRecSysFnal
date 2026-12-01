FROM php:8.4-cli-bookworm AS php-base

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libsqlite3-dev libzip-dev libcurl4-openssl-dev libonig-dev \
    && docker-php-ext-install curl mbstring pdo_pgsql pdo_sqlite zip \
    && rm -rf /var/lib/apt/lists/*

FROM php-base AS php-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY . .

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

FROM node:24-bookworm-slim AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
COPY --from=php-deps /app/vendor ./vendor

RUN npm run build

FROM php-base

WORKDIR /var/www/html

ENV LOG_CHANNEL=stderr

COPY . .
COPY --from=php-deps /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && touch database/database.sqlite \
    && chmod -R ug+rwX storage bootstrap/cache

EXPOSE 10000

CMD ["sh", "-c", "php artisan optimize:clear && php artisan migrate --force && php artisan db:seed --class=GuidanceCounselorSeeder --force && exec php artisan serve --host=0.0.0.0 --port=${PORT:-10000}"]
