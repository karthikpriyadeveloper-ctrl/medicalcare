#!/usr/bin/env sh
set -e

PORT="${PORT:-10000}"

# Bind Apache to Render's dynamically assigned PORT
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure Laravel writable directories exist with correct permissions
mkdir -p \
    /var/www/html/storage/app/public \
    /var/www/html/storage/app/private \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Remove any stale Vite dev hot file
rm -f /var/www/html/public/hot

# Create public storage symlink if not present
if [ ! -L /var/www/html/public/storage ] && [ ! -e /var/www/html/public/storage ]; then
    php /var/www/html/artisan storage:link --no-interaction || true
fi

# Discover packages
php /var/www/html/artisan package:discover --ansi --no-interaction || true

# Run pending database migrations safely (errors surface directly in Render logs)
echo "Running pending Laravel database migrations..."
php /var/www/html/artisan migrate --force --no-interaction

# Warm Laravel caches for production
php /var/www/html/artisan config:cache --no-interaction || true
php /var/www/html/artisan route:cache --no-interaction || true
php /var/www/html/artisan view:cache --no-interaction || true

# Re-ensure compiled views and cache files remain writable by Apache
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

exec apache2-foreground
