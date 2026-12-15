FROM composer:2.11.2 AS composer-build

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --ignore-platform-req=ext-mbstring

# Adds phpunit and the autoload-dev mapping on top of the production vendor dir above.
# Used exclusively by the test stage below — never shipped in the app image.
FROM composer-build AS composer-build-dev
RUN composer install --optimize-autoloader --no-interaction --ignore-platform-req=ext-mbstring

FROM node:26-alpine AS js-build

WORKDIR /srv/client
COPY client/package* ./
RUN npm install
COPY client/*.js ./

RUN npm run build

FROM php:8.5.12-apache-trixie AS app
ARG VERSION
ENV VERSION=$VERSION

WORKDIR /srv/metadata_manager

# The official image no longer bundles mbstring from PHP 8.6; src/views/field.php uses mb_strlen.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libonig-dev \
 && docker-php-ext-install mbstring \
 && rm -rf /var/lib/apt/lists/*

# Use the default production configuration
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
RUN a2enmod rewrite
RUN echo "ServerName localhost\nServerAdmin webmaster@localhost" >> /etc/apache2/apache2.conf
COPY vhost.conf /etc/apache2/sites-available/000-default.conf

COPY --from=composer-build /app/vendor ./vendor

COPY src .
COPY --from=js-build /srv/client/dist/script.js* html/

# Runs the test suite inside the same PHP image (same base image, extensions, php.ini)
# that app ships with, so a missing extension in a base-image bump fails CI rather than
# only surfacing at runtime. Keeps the unflattened src/ and tests/ layout the tests expect,
# alongside app's own flattened copy above — this stage is never shipped.
FROM app AS test
COPY --from=composer-build-dev /app/vendor ./vendor
COPY src ./src
COPY tests ./tests
COPY phpunit.xml ./phpunit.xml
CMD ["vendor/bin/phpunit"]
