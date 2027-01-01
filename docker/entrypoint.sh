#!/bin/sh
# Prepares the application on every start, then runs the web server.
set -e
cd /app

# The first start writes the key into the mounted .env. Keep that file: it encrypts the account passwords.
if [ -z "$APP_KEY" ] && ! grep -q '^APP_KEY=.' .env; then
    php artisan key:generate --force
fi

php artisan config:clear
php artisan guard:install --skip-env --no-interaction
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
