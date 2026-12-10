# syntax=docker/dockerfile:1

# Debian, not Alpine. The FrankenPHP image is glibc-based and cannot run a musl-linked node binary.
FROM node:22-bookworm-slim AS node

FROM dunglas/frankenphp:1-php8.6 AS base
RUN install-php-extensions pdo_pgsql pdo_sqlite intl bcmath zip gd pcntl opcache \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
# Only the binary, for the SSR renderer. vite.config.ts bundles every SSR dependency, so no node_modules ship.
COPY --from=node /usr/local/bin/node /usr/local/bin/node
RUN node --version
WORKDIR /app

# Composer runs on the runtime image, so its platform and extension checks see the real PHP 8.6 and extensions.
FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-autoloader --no-scripts --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# The Wayfinder Vite plugin runs php artisan during the build, so assets build on the PHP image.
FROM base AS assets
COPY --from=node /usr/local/lib/node_modules/npm /usr/local/lib/node_modules/npm
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY . .
COPY --from=vendor /app/vendor ./vendor
# Vite bakes VITE_* variables into the bundles. Railway passes service variables as build arguments.
ARG APP_NAME=Laravel
ENV VITE_APP_NAME=$APP_NAME
RUN npm run build:ssr

FROM base
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY --from=assets /app/bootstrap/ssr ./bootstrap/ssr
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/app-entrypoint
RUN php artisan package:discover --ansi

ENV PORT=8080
ENV NODE_ENV=production
ENV LOG_CHANNEL=stderr
EXPOSE 8080
ENTRYPOINT ["/usr/local/bin/app-entrypoint"]
CMD []
