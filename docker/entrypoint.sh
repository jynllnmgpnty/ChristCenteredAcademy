#!/usr/bin/env sh
set -e

PORT_TO_USE="${PORT:-10000}"

# Update Apache listen port dynamically for Render
sed -ri "s/Listen [0-9]+/Listen ${PORT_TO_USE}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT_TO_USE}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure runtime directories exist and are writable
mkdir -p \
    /var/www/html/storage/app/public/avatars \
    /var/www/html/storage/app/public/students/profiles \
    /var/www/html/storage/app/private \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Ensure public/storage symlink exists
php artisan storage:link --force || true

# Clear stale file-based bootstrap caches before migrations
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true
if [ -n "${APP_KEY}" ]; then
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

# Optionally run migrations on boot (useful on Render free tier without pre-deploy hooks)
if [ "${RUN_MIGRATIONS_ON_BOOT:-false}" = "true" ]; then
    php artisan migrate --force
fi

exec apache2-foreground
