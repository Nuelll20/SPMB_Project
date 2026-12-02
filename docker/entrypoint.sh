#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Pastikan hanya mpm_prefork yang aktif di Apache
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*

# Konfigurasi port Apache sesuai env PORT dari platform PaaS (Railway / Render)
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Pastikan struktur folder storage & cache tersedia (termasuk jika Volume baru dipasang)
mkdir -p \
    storage/app/private/berkas \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Pastikan symlink public/storage tersedia
php artisan storage:link --force >/dev/null 2>&1 || true

# Jalankan migrasi otomatis dengan retry singkat (antisipasi MySQL baru selesai boot)
if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
    echo "Running database migrations..."
    for attempt in 1 2 3 4 5; do
        if php artisan migrate --force; then
            break
        fi
        if [ "$attempt" -eq 5 ]; then
            echo "Database migration failed after 5 attempts."
            exit 1
        fi
        echo "Database not ready yet, retrying in 3s (attempt ${attempt}/5)..."
        sleep 3
    done
fi

# Seed akun demo & batch aktif (idempoten) jika RUN_DEMO_SEED=true
if [ "${RUN_DEMO_SEED:-true}" = "true" ]; then
    echo "Running PameranSeeder..."
    php artisan db:seed --class=PameranSeeder --force
fi

# Cache konfigurasi, route, dan view untuk performa produksi
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
