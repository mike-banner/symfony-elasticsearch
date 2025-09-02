FROM php:8.2-fpm

# Installer dépendances
RUN apt-get update && apt-get install -y \
    git unzip libicu-dev libzip-dev \
    && docker-php-ext-install pdo pdo_mysql intl zip

# Installer Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Config PHP personnalisée
COPY php/php.ini /usr/local/etc/php/conf.d/custom.ini

WORKDIR /var/www/html
