#!/bin/sh
set -e

export PORT="${PORT:-8080}"
envsubst '${PORT}' < /etc/nginx/nginx.conf.template > /etc/nginx/nginx.conf

# Ensure SQLite file exists if SQLite driver is active
if [ "${DB_CONNECTION}" = "sqlite" ] && [ ! -f /var/www/html/database/database.sqlite ]; then
    touch /var/www/html/database/database.sqlite
    chown www-data:www-data /var/www/html/database/database.sqlite
fi

# Run migrations safely in production
php artisan migrate --force --no-interaction

# Optionally seed initial demo stories + support links when explicitly enabled
if [ "${AUTO_SEED_DEMO}" = "true" ]; then
    php artisan db:seed --force --no-interaction
fi

# Warm production caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Launch PHP-FPM in background and Nginx in foreground
php-fpm -D
exec nginx -g "daemon off;"
