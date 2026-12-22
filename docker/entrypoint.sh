#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Sesuaikan port Apache dengan variabel PORT dari Render
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Pastikan direktori writable tersedia dan dimiliki www-data
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache public/uploads/artikel public/uploads/galeri public/uploads/profil
chown -R www-data:www-data storage bootstrap/cache public/uploads

# Bersihkan cache lama
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# Jalankan migrasi & seeder demo secara idempoten (jika DB_HOST sudah diisi)
if [ -n "${DB_HOST:-}" ] && [ "${DB_HOST}" != "127.0.0.1" ]; then
    echo "[NusantaraPlate] Menjalankan migrate --seed --force..."
    php artisan migrate --seed --force || echo "[NusantaraPlate] Peringatan: migrate gagal, periksa variabel DB_* di Render."
fi

php artisan config:cache || true
php artisan view:cache || true

exec apache2-foreground
