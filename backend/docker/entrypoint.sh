#!/bin/sh
set -e

export PORT="${PORT:-8000}"

# Render Nginx config with runtime PORT (required by Render.com)
envsubst '${PORT}' < /etc/nginx/http.d/default.conf.template > /etc/nginx/http.d/default.conf

# Ensure runtime directories and permissions exist
mkdir -p storage/app/public/uploads/books \
         storage/framework/cache/data \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs \
         bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Ensure storage symlink exists
if [ ! -L public/storage ] && [ ! -e public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

# Package discovery in case env/providers differ at runtime
php artisan package:discover --ansi --no-interaction || true

# Run migrations (and initial seed) automatically when enabled
if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
    echo "[entrypoint] Waiting for database ${DB_HOST:-127.0.0.1}:${DB_PORT:-3306}..."
    RETRIES=30
    until php -r "
        \$host = getenv('DB_HOST') ?: '127.0.0.1';
        \$port = (int)(getenv('DB_PORT') ?: 3306);
        \$fp = @fsockopen(\$host, \$port, \$errno, \$errstr, 3);
        if (\$fp) { fclose(\$fp); exit(0); }
        exit(1);
    "; do
        RETRIES=$((RETRIES - 1))
        if [ "$RETRIES" -le 0 ]; then
            echo "[entrypoint] ERROR: Database not reachable after waiting."
            exit 1
        fi
        echo "[entrypoint] Database not ready yet, retrying in 2s ($RETRIES left)..."
        sleep 2
    done

    echo "[entrypoint] Running database migrations..."
    php artisan migrate --force --no-interaction

    if [ "${AUTO_SEED:-true}" = "true" ]; then
        USER_COUNT=$(php -r "
            require 'vendor/autoload.php';
            \$app = require 'bootstrap/app.php';
            \$kernel = \$app->make(Illuminate\Contracts\Console\Kernel::class);
            \$kernel->bootstrap();
            try {
                echo \Illuminate\Support\Facades\DB::table('user')->count();
            } catch (\Throwable \$e) {
                echo 'ERR';
            }
        ")
        if [ "$USER_COUNT" = "0" ]; then
            echo "[entrypoint] Empty user table detected — running DatabaseSeeder..."
            php artisan db:seed --force --no-interaction
        else
            echo "[entrypoint] Seed skipped (user table count: $USER_COUNT)."
        fi
    fi
fi

# Cache config/routes/views in production for better performance
if [ "${APP_ENV:-local}" = "production" ]; then
    php artisan config:cache --no-interaction || true
    php artisan route:cache --no-interaction || true
    php artisan view:cache --no-interaction || true
else
    php artisan config:clear --no-interaction || true
fi

echo "[entrypoint] Starting PHP-FPM and Nginx on port ${PORT}..."
php-fpm -D
exec nginx -g 'daemon off;'
