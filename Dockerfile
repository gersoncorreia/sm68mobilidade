# ==============================================================================
# Stage 1: Frontend Build (Node 20 + Vite + Tailwind v4 + Vue 3)
# ==============================================================================
FROM node:20-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json* ./
RUN if [ -f package-lock.json ]; then npm ci; else npm install; fi

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build

# ==============================================================================
# Stage 2: PHP 8.3-FPM Application (Laravel + PostgreSQL)
# ==============================================================================
FROM php:8.3-fpm AS app

WORKDIR /var/www

# Dependências do sistema e extensões PHP necessárias para Laravel + PostgreSQL
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    unzip \
    libpq-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libwebp-dev \
    libonig-dev \
    libzip-dev \
    libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        pgsql \
        gd \
        mbstring \
        bcmath \
        pcntl \
        zip \
        intl \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Configurações recomendadas de PHP/OPcache para produção
RUN { \
    echo "upload_max_filesize=25M"; \
    echo "post_max_size=25M"; \
    echo "memory_limit=256M"; \
    echo "max_execution_time=60"; \
    echo "opcache.enable=1"; \
    echo "opcache.memory_consumption=128"; \
    echo "opcache.interned_strings_buffer=16"; \
    echo "opcache.max_accelerated_files=10000"; \
    echo "opcache.validate_timestamps=0"; \
} > /usr/local/etc/php/conf.d/sm68-production.ini

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Instala dependências PHP (camada cacheável)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Copia código da aplicação e assets compilados pelo Vite
COPY . .
COPY --from=frontend /app/public/build ./public/build

# Gera autoloader otimizado e ajusta permissões
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && mkdir -p storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        storage/app/public \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 9000

CMD ["php-fpm"]

# ==============================================================================
# Stage 3: Nginx servindo /var/www/public (com assets compilados atualizados)
# ==============================================================================
FROM nginx:1.27-alpine AS nginx

WORKDIR /var/www

COPY --from=app /var/www/public /var/www/public
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf

RUN ln -sfn /var/www/storage/app/public /var/www/public/storage

EXPOSE 80
