#!/usr/bin/env bash
set -euo pipefail

DEPLOY_PATH="/var/www/chatbot"

cd "$DEPLOY_PATH"

git pull origin main

composer install --no-dev --optimize-autoloader

php artisan migrate --force

php artisan optimize

chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

supervisorctl restart chatbot-queue:*
supervisorctl restart chatbot-scheduler

echo "Deploy complete."
