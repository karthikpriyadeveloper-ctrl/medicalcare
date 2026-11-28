# syntax=docker/dockerfile:1

# -----------------------------------------------------------------------------
# Stage 1: Build Vite frontend assets (Node 22 for Vite 8 + Tailwind CSS v4)
# -----------------------------------------------------------------------------
FROM node:22-alpine AS frontend

WORKDIR /app

COPY package.json vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm install --no-audit --no-fund \
    && npm run build

# -----------------------------------------------------------------------------
# Stage 2: Production PHP 8.4 + Apache runtime for Render.com
# -----------------------------------------------------------------------------
FROM php:8.4-apache

ENV DEBIAN_FRONTEND=noninteractive \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PORT=10000

# Install system dependencies, CA certificates (for SSL MySQL/PostgreSQL), and PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        git \
        unzip \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libpq-dev \
        libsqlite3-dev \
        libwebp-dev \
        libxml2-dev \
        libzip-dev \
    && update-ca-certificates \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        opcache \
        pdo_mysql \
        pdo_pgsql \
        pdo_sqlite \
        zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache modules required by Laravel
RUN a2enmod rewrite headers

# Configure Apache DocumentRoot to Laravel's /public directory
RUN sed -i 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' \
        '<Directory /var/www/html/public>' \
        '    Options -Indexes +FollowSymLinks' \
        '    AllowOverride All' \
        '    Require all granted' \
        '</Directory>' \
        'ServerName localhost' \
        > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

# Production PHP & OPcache configuration
RUN printf '%s\n' \
        'expose_php = Off' \
        'display_errors = Off' \
        'log_errors = On' \
        'error_log = /proc/self/fd/2' \
        'memory_limit = 256M' \
        'upload_max_filesize = 20M' \
        'post_max_size = 25M' \
        'max_execution_time = 60' \
        'opcache.enable = 1' \
        'opcache.enable_cli = 0' \
        'opcache.memory_consumption = 128' \
        'opcache.interned_strings_buffer = 16' \
        'opcache.max_accelerated_files = 10000' \
        'opcache.validate_timestamps = 0' \
        > /usr/local/etc/php/conf.d/99-production.ini

# Install Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies (cached layer when composer files are unchanged)
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --prefer-dist \
        --no-scripts \
        --optimize-autoloader

# Copy application source and compiled Vite assets
COPY . .
COPY --from=frontend /app/public/build ./public/build

# Install entrypoint script and normalize line endings for Linux compatibility
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

# Prepare Laravel writable directories, regenerate optimized autoloader, and set permissions
RUN mkdir -p \
        storage/app/public \
        storage/app/private \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/testing \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && composer dump-autoload --no-dev --optimize --no-scripts \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
