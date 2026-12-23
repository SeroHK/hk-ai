# Stage 1: Build Vue 3 + Tailwind CSS production bundle
FROM node:20-alpine AS frontend
WORKDIR /app

ARG VITE_ENABLE_ADS=false
ENV VITE_ENABLE_ADS=${VITE_ENABLE_ADS}

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
RUN npm run build

# Stage 2: Install production PHP dependencies
FROM composer:2 AS vendor
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

# Stage 3: Production PHP 8.2-FPM + Nginx runtime
FROM php:8.2-fpm-alpine AS runtime
WORKDIR /var/www/html

RUN apk add --no-cache \
        nginx \
        gettext \
        curl \
        postgresql-dev \
        sqlite-dev \
        oniguruma-dev \
        libxml2-dev \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_pgsql \
        pdo_mysql \
        pdo_sqlite \
        mbstring \
        xml \
        opcache \
    && rm -rf /var/cache/apk/*

# Harden PHP runtime settings
RUN { \
        echo "expose_php = Off"; \
        echo "display_errors = Off"; \
        echo "log_errors = On"; \
        echo "error_log = /dev/stderr"; \
        echo "opcache.enable = 1"; \
        echo "opcache.memory_consumption = 128"; \
        echo "opcache.max_accelerated_files = 10000"; \
        echo "opcache.validate_timestamps = 0"; \
    } > /usr/local/etc/php/conf.d/zz-hkai-prod.ini

# Copy application source, Composer vendor, and built Vite assets
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build

# Configure Nginx & startup script
COPY docker/nginx.conf /etc/nginx/nginx.conf.template
COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache database \
    && chmod -R 775 storage bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PORT=8080

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS "http://127.0.0.1:${PORT}/up" || exit 1

CMD ["/usr/local/bin/start.sh"]
