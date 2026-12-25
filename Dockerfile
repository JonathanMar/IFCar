FROM composer:2 AS build
WORKDIR /app
COPY . .
RUN composer install --no-dev --no-interaction --classmap-authoritative

FROM php:8.6-apache
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/* \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && a2enmod rewrite headers
COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
COPY --chmod=755 deploy/start.sh /usr/local/bin/start-ifcar
WORKDIR /app
COPY --from=build /app /app
ENV SQLITE_PATH=/tmp/ifcar/demo.sqlite
EXPOSE 80
CMD ["start-ifcar"]
