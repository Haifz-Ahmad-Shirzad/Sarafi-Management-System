FROM node:22-bookworm-slim AS assets
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM php:8.3-fpm-bookworm

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    PHP_OPCACHE_ENABLE=1 \
    PHP_OPCACHE_VALIDATE_TIMESTAMPS=0 \
    PORT=8080

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        nginx supervisor gettext-base \
        libpq5 libzip4 libpng16-16 libjpeg62-turbo libfreetype6 libxml2 \
        libicu72 libonig5 libcurl4 \
        $PHPIZE_DEPS \
        libpq-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        libxml2-dev libicu-dev libonig-dev libcurl4-openssl-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath curl dom gd intl mbstring opcache pcntl pdo_pgsql pgsql \
        simplexml xml xmlreader xmlwriter zip \
    && apt-get purge -y --auto-remove \
        $PHPIZE_DEPS libpq-dev libzip-dev libpng-dev libjpeg62-turbo-dev \
        libfreetype6-dev libxml2-dev libicu-dev libonig-dev libcurl4-openssl-dev \
    && rm -rf /var/lib/apt/lists/* /var/cache/apt/* \
    && rm -f /etc/nginx/sites-enabled/default /etc/nginx/conf.d/default.conf

WORKDIR /var/www/html

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress \
    --optimize-autoloader --no-scripts

COPY . .
COPY --from=assets /build/public/build ./public/build
RUN composer dump-autoload --no-dev --optimize-autoloader --no-interaction --no-scripts \
    && php artisan package:discover --ansi --no-interaction \
    && mkdir -p storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/framework/testing storage/logs \
        storage/app/private storage/app/public bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R u+rwX,g+rwX storage bootstrap/cache \
    && rm -f /usr/local/bin/composer

COPY docker/nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY docker/supervisord.conf /etc/supervisor/conf.d/aolms.conf
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/aolms-entrypoint

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/aolms-entrypoint"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/aolms.conf"]