# Mesamatrix runs in two containers, which share the generated website through
# a volume (see compose.yaml):
#  * app: the PHP command line tool, which updates the data and builds the
#    website, regularly;
#  * webapp: Apache, which serves the website.

#################
## Build image
##

FROM alpine:3.24 AS build

RUN apk add --no-cache composer

WORKDIR /app

RUN mkdir assets config src templates vendor
COPY assets ./assets/
COPY config ./config/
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

# Update Mesamatrix regularly.
COPY docker/crontab /etc/crontabs/root

# Build the website when the container starts, so that it matches this version
# of Mesamatrix (e.g. new templates or assets after an upgrade), then run cron.
# Without data yet, `build` generates a page explaining how to set Mesamatrix
# up.
CMD ["sh", "-c", "./mesamatrixctl build; exec crond -f"]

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

# Point Apache to the site/ directory
ENV APACHE_DOCUMENT_ROOT=/var/www/html/site
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Copy Mesamatrix into /var/www/html/
COPY --from=build /app/ /var/www/html/
