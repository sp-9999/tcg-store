FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libcurl4-openssl-dev \
    && docker-php-ext-install pdo_pgsql \
    && (php -m | grep -qi '^curl$' || docker-php-ext-install curl) \
    && rm -rf /var/lib/apt/lists/* \
    && sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:10000>/' /etc/apache2/sites-available/000-default.conf \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY public/ /var/www/html/
RUN find /var/www/html -name '*.php' -type f -exec sh -c 'for file do php -l "$file" || exit 1; done' sh {} +
EXPOSE 10000
