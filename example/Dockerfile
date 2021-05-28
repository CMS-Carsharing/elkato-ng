FROM docker.io/library/php:7.4-apache

RUN a2enmod rewrite
RUN docker-php-ext-install mysqli

COPY example/php.ini/ $PHP_INI_DIR/conf.d/