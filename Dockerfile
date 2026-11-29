FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev libsqlite3-dev \
    && docker-php-ext-install mbstring pdo_mysql pdo_sqlite \
    && printf 'display_errors=Off\nlog_errors=On\n' > /usr/local/etc/php/conf.d/99-production.ini \
    && a2enmod headers \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html

EXPOSE 80
CMD ["apache2-foreground"]
