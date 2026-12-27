FROM php:8.3-fpm-alpine

# Same extensions you will enable in cPanel's "Select PHP Version": pdo_mysql, gd, intl, zip, bcmath, opcache.
RUN apk add --no-cache bash git unzip icu-dev libzip-dev libpng-dev libjpeg-turbo-dev freetype-dev mysql-client \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd intl zip bcmath opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/gumi.ini
COPY docker/php/entrypoint.sh /usr/local/bin/gumi-entrypoint
RUN chmod +x /usr/local/bin/gumi-entrypoint

WORKDIR /var/www/html
ENTRYPOINT ["gumi-entrypoint"]
CMD ["php-fpm"]
