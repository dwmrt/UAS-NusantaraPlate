#!/usr/bin/env bash
set -e

mkdir -p /tmp/apache2 \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/cache/data \
    storage/logs \
    bootstrap/cache \
    public/uploads/artikel \
    public/uploads/galeri \
    public/uploads/profil

# Bersihkan cache lama sebelum menerapkan env dari Hugging Face Secrets
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# Jalankan migrasi & seeder demo secara idempoten bila DB_HOST sudah dikonfigurasi
if [ -n "${DB_HOST:-}" ] && [ "${DB_HOST}" != "127.0.0.1" ]; then
    echo "[NusantaraPlate] Menjalankan migrate --seed --force..."
    php artisan migrate --seed --force || echo "[NusantaraPlate] Peringatan: migrate gagal, periksa Secrets DB_* di Hugging Face Space."
fi

php artisan config:cache || true
php artisan view:cache || true

exec apache2-foreground
