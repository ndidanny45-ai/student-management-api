FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN sed -ri -e 's!/var/www/html!/var/www/html/public!g' \
    /etc/apache2/sites-available/000-default.conf \
    /etc/apache2/apache2.conf

COPY public/ /var/www/html/public/
COPY src/ /var/www/html/src/
COPY config/ /var/www/html/config/
COPY database/schema.sql /var/www/html/database/schema.sql

EXPOSE 80
