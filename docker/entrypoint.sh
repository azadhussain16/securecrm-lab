#!/usr/bin/env bash
# =============================================================================
#  SecureCRM Lab – container initialisation
#
#  1. Creates .env from .env.example if missing
#  2. Generates a persistent APP_KEY (stored in the storage volume)
#  3. Waits for MySQL, runs migrations
#  4. Seeds demo data ONLY when the users table is empty, so restarts keep
#     tester-created records. Reset explicitly with:
#        docker compose exec app php artisan demo:reset --force
#  5. Generates the OpenAPI documentation
# =============================================================================
set -euo pipefail

cd /var/www/html

log() { echo "[securecrm] $*"; }

if [ "${APP_ENV:-local}" = "production" ] && [ "${LAB_MODE:-safe}" = "vulnerable" ]; then
    log "Refusing to start: LAB_MODE=vulnerable is not allowed with APP_ENV=production."
    exit 1
fi

[ -f .env ] || { cp .env.example .env; log "Created .env from .env.example"; }

# --- Persistent application key ----------------------------------------------
KEY_FILE=storage/app/.app_key
if [ -z "${APP_KEY:-}" ]; then
    if [ ! -s "$KEY_FILE" ]; then
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$KEY_FILE"
        chmod 600 "$KEY_FILE"
        log "Generated a new APP_KEY (persisted in the storage volume)"
    fi
    APP_KEY="$(cat "$KEY_FILE")"
    export APP_KEY
fi

# --- Wait for the database -----------------------------------------------------
log "Waiting for MySQL at ${DB_HOST:-127.0.0.1}:${DB_PORT:-3306}…"
for attempt in $(seq 1 60); do
    if php docker/db-check.php ping >/dev/null 2>&1; then
        break
    fi
    if [ "$attempt" -eq 60 ]; then
        log "Database did not become available in time."
        exit 1
    fi
    sleep 2
done

# --- Schema and demo data ------------------------------------------------------
php artisan migrate --force

if [ "$(php docker/db-check.php users)" = "0" ]; then
    log "Empty database – seeding demo data and accounts…"
    php artisan db:seed --force
else
    log "Existing data found – skipping seeders (use demo:reset to start over)."
fi

php artisan l5-swagger:generate >/dev/null || log "Warning: OpenAPI generation failed"
php artisan optimize:clear >/dev/null

if [ "${APP_ENV:-local}" = "production" ]; then
    php artisan config:cache && php artisan route:cache && php artisan view:cache
fi

chown -R www-data:www-data storage bootstrap/cache

log "SecureCRM Lab is ready on ${APP_URL:-http://127.0.0.1:8080} (LAB_MODE=${LAB_MODE:-safe})"
exec "$@"
