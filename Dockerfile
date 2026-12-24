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

# Konfigurasi Apache pada port 7860 (non-root friendly untuk Hugging Face Spaces)
RUN a2enmod rewrite headers \
    && sed -ri -e 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!/var/www/html/public/!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's/Listen 80/Listen 7860/g' /etc/apache2/ports.conf \
    && sed -ri -e 's/<VirtualHost \*:80>/<VirtualHost *:7860>/g' /etc/apache2/sites-available/000-default.conf \
    && printf 'ServerName localhost\n<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel \
    && ln -sf /dev/stdout /var/log/apache2/access.log \
    && ln -sf /dev/stderr /var/log/apache2/error.log

# Batas upload PHP & konfigurasi memori
RUN printf 'upload_max_filesize=8M\npost_max_size=12M\nmemory_limit=256M\n' > /usr/local/etc/php/conf.d/nusantara.ini

# Buat user non-root UID 1000 sesuai standar Hugging Face Spaces
RUN useradd -m -u 1000 user

# Pasang Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Pasang dependensi produksi Laravel
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Salin seluruh kode aplikasi
COPY . .

# Optimasi autoload & registrasi paket Laravel
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi

# Siapkan entrypoint (hapus CRLF jika diedit di Windows) dan izin folder untuk UID 1000
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p /tmp/apache2 storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache public/uploads/artikel public/uploads/galeri public/uploads/profil \
    && chown -R user:user /var/www/html /tmp/apache2

# Default produksi (Secrets di HF Spaces cukup: APP_KEY, APP_URL, DB_HOST, DB_USERNAME, DB_PASSWORD)
ENV APP_NAME="Nusantara Plate" \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=file \
    SESSION_LIFETIME=30 \
    CACHE_STORE=file \
    DB_CONNECTION=mysql \
    DB_PORT=4000 \
    DB_DATABASE=test \
    MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt \
    APACHE_RUN_DIR=/tmp/apache2 \
    APACHE_LOCK_DIR=/tmp/apache2 \
    APACHE_PID_FILE=/tmp/apache2/apache2.pid \
    APACHE_LOG_DIR=/tmp/apache2 \
    PORT=7860

USER user

EXPOSE 7860

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
