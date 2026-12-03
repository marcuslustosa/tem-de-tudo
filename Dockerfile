FROM php:8.2-fpm

# Nginx na frente do PHP-FPM + extensoes do Laravel
RUN apt-get update && apt-get install -y \
    nginx \
    libpq-dev \
    libzip-dev \
    zip unzip git curl \
    libpng-dev libonig-dev libxml2-dev \
    && docker-php-ext-install pdo pdo_pgsql pgsql zip mbstring exif pcntl bcmath gd opcache \
    && rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default

# Ajustes PHP (opcache sem checar timestamps: o codigo so muda a cada deploy)
RUN { \
      echo "opcache.enable=1"; \
      echo "opcache.memory_consumption=192"; \
      echo "opcache.interned_strings_buffer=16"; \
      echo "opcache.max_accelerated_files=20000"; \
      echo "opcache.validate_timestamps=0"; \
    } > /usr/local/etc/php/conf.d/opcache.ini \
    && echo "memory_limit=512M" > /usr/local/etc/php/conf.d/memory-limit.ini \
    && echo "upload_max_filesize=20M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size=20M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "max_execution_time=300" >> /usr/local/etc/php/conf.d/uploads.ini

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Instala dependências PHP com cache de layers
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Copia todo o backend Laravel
COPY backend ./

# Autoload otimizado
RUN composer dump-autoload --optimize --no-dev

# Configuracao do Nginx e do PHP-FPM
COPY backend/docker/nginx.conf /etc/nginx/nginx.template.conf
COPY backend/docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-winvo.conf

# Diretórios obrigatórios
RUN mkdir -p \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/cache \
    storage/logs \
    bootstrap/cache

# Permissões
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 8080

# Script de inicializacao: adapta a porta da Railway, exporta DB_* a partir de DATABASE_URL e sobe nginx + php-fpm
COPY backend/docker/start-railway.sh /usr/local/bin/start-railway.sh
RUN chmod +x /usr/local/bin/start-railway.sh

# Garante que o script de boot sempre rode (mesmo com command override)
ENTRYPOINT ["start-railway.sh"]
