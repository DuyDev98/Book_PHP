# Backend Dockerfile — Laravel 12 REST API (PHP 8.2-FPM + Nginx)
# Supports both local Docker Compose (port 8000) and Render Free Web Service ($PORT)
FROM php:8.2-fpm-alpine

# Install system dependencies & PHP extensions required by Laravel + MySQL/TiDB SSL
RUN apk add --no-cache \
        nginx \
        gettext \
        ca-certificates \
        bash \
        curl \
        git \
        unzip \
        zip \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        oniguruma-dev \
        libxml2-dev \
        libzip-dev \
        icu-dev \
    && update-ca-certificates \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        opcache \
    && rm -rf /var/cache/apk/*

# Copy Composer binary from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Recommended PHP production settings
RUN { \
        echo 'upload_max_filesize=20M'; \
        echo 'post_max_size=25M'; \
        echo 'memory_limit=256M'; \
        echo 'max_execution_time=60'; \
        echo 'opcache.enable=1'; \
        echo 'opcache.validate_timestamps=0'; \
        echo 'opcache.max_accelerated_files=10000'; \
        echo 'opcache.memory_consumption=128'; \
    } > /usr/local/etc/php/conf.d/bookstore.ini

WORKDIR /var/www/html

# Install composer dependencies first for better layer caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Copy application source
COPY . .

# Re-run optimized autoloader & package discovery
RUN composer dump-autoload --optimize --no-dev --no-scripts \
    && mkdir -p storage/app/public/uploads/books \
                storage/framework/cache/data \
                storage/framework/sessions \
                storage/framework/views \
                storage/logs \
                bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Nginx template & entrypoint script
COPY docker/nginx.conf.template /etc/nginx/http.d/default.conf.template
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && sed -i 's/\r$//' /usr/local/bin/entrypoint.sh

ENV PORT=8000
EXPOSE 8000

CMD ["/usr/local/bin/entrypoint.sh"]
