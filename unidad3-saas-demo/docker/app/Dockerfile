# syntax=docker/dockerfile:1

# ---------- Stage 1: builder ----------
# Installs production PHP dependencies and compiles only the extensions the
# app needs. Nothing from this stage ships except the resulting /app tree.
FROM php:8.4-cli-alpine AS builder

RUN apk add --no-cache \
        git \
        unzip \
        libpq-dev \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
    && docker-php-ext-install pdo_pgsql intl zip opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Dependency layer first so code changes do not invalidate composer cache.
COPY src/composer.json src/composer.lock ./

RUN composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader \
        --no-scripts

COPY src/ ./

RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

# ---------- Stage: assets ----------
# Vite bundle. public/build is gitignored, so a clean clone has no assets.
FROM node:22-alpine AS assets

WORKDIR /app

COPY src/package.json src/package-lock.json ./

RUN npm ci

COPY src/ ./

# El bundle de Vite importa Livewire desde vendor/ (dependencia Composer):
# se reutiliza el vendor ya instalado por la etapa builder.
COPY --from=builder /app/vendor /app/vendor

RUN npm run build

# ---------- Stage 2: runtime ----------
# Minimal image: PHP runtime + shared libraries only. No compilers, git,
# node/npm or Composer.
FROM php:8.4-cli-alpine AS runtime

RUN apk add --no-cache \
        libpq \
        icu-libs \
        libzip \
        oniguruma \
    && apk add --no-cache --virtual .build-deps \
        libpq-dev \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
    && docker-php-ext-install pdo_pgsql intl zip opcache \
    && apk del .build-deps

RUN { \
        echo 'opcache.enable=1'; \
        echo 'opcache.validate_timestamps=1'; \
        echo 'opcache.revalidate_freq=0'; \
        echo 'opcache.memory_consumption=256'; \
    } > /usr/local/etc/php/conf.d/opcache.ini

WORKDIR /var/www/html

COPY --from=builder /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build

# Dedicated non-privileged user; only Laravel's writable dirs are owned by it.
RUN addgroup -g 1001 -S appgroup \
    && adduser -u 1001 -S appuser -G appgroup \
    && chown -R appuser:appgroup storage bootstrap/cache

USER appuser

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
