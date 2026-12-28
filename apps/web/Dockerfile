FROM php:8.4-cli-bookworm AS php-base
RUN apt-get update && apt-get install -y --no-install-recommends curl git unzip libpq-dev libonig-dev libsqlite3-dev libzip-dev libxml2-dev
RUN for ext in pdo_pgsql pdo_sqlite mbstring zip dom xml xmlreader xmlwriter simplexml pcntl bcmath; do php -m | grep -Fxiq "$ext" || docker-php-ext-install -j$(nproc) "$ext" || exit 1; done
RUN pecl install redis-6.3.0 && docker-php-ext-enable redis && rm -rf /var/lib/apt/lists/*
COPY docker/uploads.ini /usr/local/etc/php/conf.d/90-researchmate-uploads.ini
WORKDIR /app

FROM php-base AS php-build
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY . .
RUN composer install --prefer-dist --no-interaction --no-progress --optimize-autoloader

FROM node:24-bookworm-slim AS frontend
WORKDIR /app
COPY . .
COPY --from=php-build /app/vendor ./vendor
RUN npm ci && npm run build

FROM php-base
COPY --from=php-build /app /app
COPY --from=frontend /app/public/build /app/public/build
RUN touch .env && mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/framework/testing storage/logs bootstrap/cache && chown -R www-data:www-data storage bootstrap/cache && chmod 0700 storage/app/private
USER www-data
EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]
