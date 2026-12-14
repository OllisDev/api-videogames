#!/bin/sh

set -e

PORT="${PORT:-80}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan config:cache
php artisan route:cache

php artisan migrate --force

php artisan db:seed --class=ProductionSeeder --force

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
