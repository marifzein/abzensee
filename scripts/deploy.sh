#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/var/www/demo-abs.maztech.my.id"
cd "$APP_DIR"

git fetch origin main
git reset --hard origin/main

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

sudo systemctl reload php8.3-fpm || true

chown -R www-data:www-data storage bootstrap/cache