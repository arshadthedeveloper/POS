FROM php:8.3-cli-alpine

RUN apk add --no-cache git zip unzip libzip-dev libpng-dev oniguruma-dev icu-dev mysql-client \
 && docker-php-ext-install pdo_mysql mbstring zip gd intl bcmath pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN pecl install redis && docker-php-ext-enable redis

WORKDIR /var/www
EXPOSE 8000
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]
