# Mesamatrix runs in two containers, which share the data through a volume (see
# compose.yaml):
#  * app: the PHP command line tool, which updates the data, regularly;
#  * webapp: Apache and PHP, which serve the website.

#################
## CSS image
##

FROM node:20-alpine AS css

WORKDIR /app

COPY tailwind.config.js ./
COPY public/css/input.css ./public/css/input.css
COPY templates ./templates/
COPY public/js ./public/js/

RUN npm install -g tailwindcss@3.4.17 >/dev/null 2>&1 && \
    tailwindcss -i ./public/css/input.css -o ./public/css/tailwind.css --minify

#################
## Build image
##
 
FROM alpine:3.24 AS build

RUN apk add --no-cache composer

WORKDIR /app

RUN mkdir config public src templates vendor
COPY config ./config/
COPY public ./public/
COPY --from=css /app/public/css/tailwind.css ./public/css/tailwind.css
COPY scripts ./scripts/
COPY src ./src/
COPY templates ./templates/
COPY \
    composer.json \
    composer.lock \
    mesamatrixctl \
    ./

RUN composer install --no-dev

#################
## App image
##

FROM php:8.5-cli-alpine AS app

RUN apk add --no-cache git

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /app

COPY --from=build /app/ ./

# A new volume gets the owner of the directory it's mounted on: use the ID of
# www-data in the webapp image (it's not the same in this one), as the website
# writes in the private directory too.
RUN mkdir private && \
    chown 33:33 private

# Update Mesamatrix regularly.
COPY docker/crontab /etc/crontabs/root

CMD ["crond", "-f"]

#################
## Webapp image
##

FROM php:8.5-apache AS webapp

RUN apt-get update && \
    apt-get install -y --no-install-recommends git && \
    apt-get clean && \
    rm -rf /var/lib/apt/lists/*

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Uncomment if in development environment:
# RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
# RUN rm /var/log/apache2/*

# Point Apache to the public/ directory
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Copy Mesamatrix into /var/www/html/
COPY --from=build /app/ /var/www/html/

# Create private directory and make it www-data:www-data so that the PHP
# scripts can write in it.
RUN mkdir /var/www/html/private && \
    chown www-data:www-data /var/www/html/private/
