FROM php:8.4-apache

RUN docker-php-ext-install pdo_mysql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && a2enmod headers

# pliki .htaccess (blokada config/, database/, includes/, tests/, logs/) musza dzialac
RUN sed -i 's#AllowOverride None#AllowOverride All#' /etc/apache2/apache2.conf

ENV TZ=Europe/Warsaw
