FROM php:8.3-apache

# Dependensi sistem & ekstensi PHP (termasuk GD + FreeType untuk captcha & pdo_mysql)
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    ca-certificates \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) pdo_mysql gd zip opcache \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan mod_rewrite Apache & arahkan DocumentRoot ke public/
RUN a2enmod rewrite headers \
    && sed -ri -e 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!/var/www/html/public/!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

# Naikkan batas upload PHP sedikit di atas batas aplikasi (2 MB) agar validasi aplikasi berjalan rapi
RUN printf 'upload_max_filesize=8M\npost_max_size=12M\nmemory_limit=256M\n' > /usr/local/etc/php/conf.d/nusantara.ini

# Pasang Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Pasang dependensi Laravel terlebih dahulu agar cache Docker lebih cepat
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Salin seluruh kode aplikasi
COPY . .

# Selesaikan autoload optimal dan registrasi paket Laravel
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi

# Siapkan folder writable & entrypoint (hapus CR jika diedit di Windows)
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache public/uploads/artikel public/uploads/galeri public/uploads/profil \
    && chown -R www-data:www-data storage bootstrap/cache public/uploads

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
ENV PORT=10000

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
