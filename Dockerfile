FROM node:22-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM php:8.3-apache-bookworm
WORKDIR /var/www/html

RUN apt-get update && apt-get install -y --no-install-recommends \
        libonig-dev \
    && docker-php-ext-install -j"$(nproc)" mbstring pdo_sqlite opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY . .
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && mkdir -p database \
    && touch database/database.sqlite \
    && export APP_ENV=local \
        APP_KEY=base64:Qml0ZVNhdnItcHJldmlldy1idWlsZC1vbmx5LWtleS0wMQ== \
        DB_CONNECTION=sqlite \
        DB_DATABASE=/var/www/html/database/database.sqlite \
        DEMO_PASSWORD="$(php -r 'echo bin2hex(random_bytes(32));')" \
    && php artisan migrate:fresh --force \
    && php artisan db:seed --force \
    && php artisan storage:link \
    && chown -R www-data:www-data storage bootstrap/cache database \
    && chmod -R ug+rwX storage bootstrap/cache database

COPY --from=frontend /app/public/build /var/www/html/public/build
COPY docker/apache-site.conf /etc/apache2/sites-available/000-default.conf
COPY docker/apache-ports.conf /etc/apache2/ports.conf
COPY docker/entrypoint.sh /usr/local/bin/bitesavr-entrypoint
RUN chmod +x /usr/local/bin/bitesavr-entrypoint

ENV PORT=10000
EXPOSE 10000
CMD ["/usr/local/bin/bitesavr-entrypoint"]
