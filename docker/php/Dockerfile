FROM php:8.4-fpm-bookworm AS base

RUN apt-get update && apt-get install -y --no-install-recommends \
        libzip-dev \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libicu-dev \
        libonig-dev \
        unzip \
        git \
        curl \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        bcmath \
        intl \
        pcntl \
        opcache \
        zip \
        gd \
        sockets

RUN curl -fsSL -o /tmp/redis.tgz https://pecl.php.net/get/redis-6.3.0.tgz \
    && pecl install /tmp/redis.tgz \
    && docker-php-ext-enable redis \
    && rm /tmp/redis.tgz

COPY docker/php/conf.d/*.ini /usr/local/etc/php/conf.d/

COPY --from=composer:2 --chown=www-data:www-data /usr/bin/composer /usr/bin/composer

RUN addgroup --system --gid 1000 medcore && \
    adduser --system --uid 1000 --gid 1000 medcore

WORKDIR /var/www/backend

RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache public && \
    chown -R medcore:medcore /var/www/backend && \
    chmod -R 775 storage bootstrap/cache

USER medcore

EXPOSE 9000

CMD ["php-fpm"]
