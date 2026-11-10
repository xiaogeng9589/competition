# Build targets used by compose.yaml: php and web.

FROM composer:2.8 AS vendor
WORKDIR /app
COPY clinic_server/composer.json clinic_server/composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-plugins \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader \
    --ignore-platform-reqs

FROM php:8.2-fpm-alpine AS php
RUN apk add --no-cache \
        libpng-dev libjpeg-turbo-dev freetype-dev libzip-dev oniguruma-dev icu-dev \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql mbstring exif pcntl bcmath gd zip intl opcache \
    && pecl install redis \
    && docker-php-ext-enable redis opcache \
    && apk del .build-deps
COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf
WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY clinic_server/ .
RUN mkdir -p \
        storage/app/public storage/framework/cache storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache
EXPOSE 9000
CMD ["php-fpm"]

FROM node:22-alpine AS web-builder
WORKDIR /app
RUN npm install -g pnpm@10
COPY clinic_web/package.json clinic_web/pnpm-lock.yaml ./
RUN pnpm install --frozen-lockfile
COPY clinic_web/ .
RUN --mount=type=secret,id=web_env,target=/app/.env pnpm run build

FROM nginx:1.27-alpine AS web
COPY docker/nginx/web.conf /etc/nginx/conf.d/default.conf
COPY --from=web-builder /app/dist /usr/share/nginx/html
EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]

# API static files are packaged alongside the PHP application for demo mode.
FROM nginx:1.27-alpine AS api
COPY docker/nginx/php.conf /etc/nginx/conf.d/default.conf
COPY clinic_server/public /var/www/html/public

# Development target: source is bind-mounted by compose.dev.yaml.
FROM node:22-alpine AS web-dev
WORKDIR /app
RUN npm install -g pnpm@10
COPY clinic_web/package.json clinic_web/pnpm-lock.yaml ./
RUN pnpm install --frozen-lockfile
COPY clinic_web/ .
EXPOSE 80
CMD ["pnpm", "dev", "--host", "0.0.0.0", "--port", "80"]
