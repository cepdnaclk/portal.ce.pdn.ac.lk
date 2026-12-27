#! /bin/bash
set -e

echo "Running: Down the site for maintenance"
php artisan down --refresh=30 --render='errors::503'

echo "Running: Create a backup of the database and storage"
php artisan portal:backup

echo "Running: Update the branch with latest"
git reset --hard
git fetch origin
sudo git pull

echo "Running: composer install in prod-mode"
# Caches from the previous release can name packages that no longer exist.
rm -f bootstrap/cache/*.php
composer install --optimize-autoloader --no-dev --no-interaction
composer dump-autoload --no-interaction

echo "Running: pnpm install"
pnpm install

echo "Running: pnpm run prod"
pnpm run prod

echo "Running: migrate the database (no seed)"
php artisan migrate

# Not running. Should check on CI/CD level
# echo "Running: Unit test"
# touch database/database.sqlite
# php artisan test

echo "Running: Optimizing the app with caching"
php artisan permission:cache-reset
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Running: Setting permissions"
sudo chown -R www-data:www-data ./

# Set directory permissions to 751 (rwxr-x--x)
sudo find ./ -type d -exec chmod 751 {} +

# Set file permissions to 740 (rwxr-----)
sudo find ./ -type f -exec chmod 740 {} +

# Ensure storage and cache directories are writable
sudo chmod -R 775 ./storage/*
sudo chmod -R 775 ./bootstrap/cache/*

echo "Running: Restarting the queue"
php artisan queue:restart

echo "Running: Disable the maintenance mode"
php artisan up