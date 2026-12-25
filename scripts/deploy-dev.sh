#! /bin/bash
set -e

echo "Running: Down the site for maintenance"
php artisan down --refresh=30 --render='errors::503'

echo "Running: Update the branch with latest"
git reset --hard
git fetch origin
sudo git pull

echo "Running: composer install in dev-mode"
# Caches from the previous release can name packages that no longer exist.
rm -f bootstrap/cache/*.php
composer install --no-interaction

echo "Running: pnpm install"
pnpm install

echo "Running: pnpm run prod"
pnpm run dev

# Not running. Should check on CI/CD level
# echo "Running: Unit test"
# touch database/database.sqlite
# php artisan test

echo "Running: migrate the database (no seed)"
php artisan migrate --force

echo "Running: Optimizing the app with caching"
php artisan permission:cache-reset
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Not run in dev mode. Must manually done
# echo "Running: Setting permissions"
# sudo chown -R www-data:www-data ./
# sudo find ./ -type f -exec chmod 751 {} \;
# sudo find ./ -type f -exec chmod 740 {} \;

echo "Running: Restarting the queue"
php artisan queue:restart

echo "Running: Disable the maintenance mode"
php artisan up