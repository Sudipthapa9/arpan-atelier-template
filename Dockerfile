FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        default-mysql-client \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd pdo_mysql \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY docker/apache-site.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-arpan.ini
COPY . /var/www/html

RUN chown -R www-data:www-data /var/www/html/uploads \
    && mkdir -p /var/log/arpan-atelier \
    && chown -R www-data:www-data /var/log/arpan-atelier

WORKDIR /var/www/html

EXPOSE 80
