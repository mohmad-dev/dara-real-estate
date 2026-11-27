#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-10000}"

# Bind Apache to Render's dynamic $PORT
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure writable Laravel directories
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Symlink public storage
php artisan storage:link --force || true

# Run pending database migrations safely
php artisan migrate --force

# Optional one-time initial seed when database has no locations yet
if [ "${SEED_DEMO_ON_BOOT:-false}" = "true" ]; then
    LOCATIONS_COUNT=$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make("Illuminate\Contracts\Console\Kernel")->bootstrap(); try { echo (int) Illuminate\Support\Facades\DB::table("locations")->count(); } catch (Throwable $e) { echo 0; }')
    if [ "${LOCATIONS_COUNT}" = "0" ]; then
        php artisan db:seed --force
    fi
fi

# Warm production caches
php artisan optimize
php artisan filament:cache-components

exec apache2-foreground
