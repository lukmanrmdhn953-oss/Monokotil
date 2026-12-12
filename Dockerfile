FROM node:24-alpine AS frontend
WORKDIR /app
COPY . .
RUN npm ci --no-audit --no-fund \
    && npm run build

FROM php:8.3-apache AS php-base
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libicu-dev \
        libonig-dev \
        libxml2-dev \
        unzip \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        curl \
        dom \
        fileinfo \
        intl \
        mbstring \
        pdo_mysql \
        xml \
        opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

FROM php-base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --optimize-autoloader

FROM php-base AS runtime
ENV APP_ENV=production \
    APP_DEBUG=false \
    DB_CONNECTION=mysql \
    FILESYSTEM_DISK=public
WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /var/www/html/vendor ./vendor
COPY --from=frontend --chown=www-data:www-data /app/public/build ./public/build
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/monokotil-entrypoint
RUN chmod +x /usr/local/bin/monokotil-entrypoint \
    && printf 'Listen 0.0.0.0:10000\n' > /etc/apache2/ports.conf \
    && mkdir -p storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs storage/app/public bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
EXPOSE 10000
ENTRYPOINT ["/usr/local/bin/monokotil-entrypoint"]
CMD ["apache2-foreground"]
