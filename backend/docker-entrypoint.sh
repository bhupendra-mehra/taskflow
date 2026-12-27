#!/bin/sh
set -e

# Cache config/routes in production & run migrations safely
php artisan config:cache
php artisan route:cache
php artisan migrate --force

# Render injects $PORT (usually 10000)
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"