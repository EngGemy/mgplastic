#!/usr/bin/env bash
# Post-deploy for MG Plastic on cPanel (split: app + public_html).
# Safe to re-run (idempotent): migrate --force, caches rebuilt, storage link refreshed.
set -euo pipefail

APP_PATH="${1:?APP_PATH required}"
PUBLIC_PATH="${2:?PUBLIC_PATH required}"

cd "$APP_PATH"

echo "==> Ensuring writable directories"
mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache storage/app/public
chmod -R ug+rwx storage bootstrap/cache 2>/dev/null || true

if [ ! -f vendor/autoload.php ]; then
  echo "==> Installing Composer dependencies on server (fallback)"
  if command -v composer >/dev/null 2>&1; then
    composer install --no-dev --optimize-autoloader --no-interaction
  else
    echo "ERROR: vendor/ missing and composer not available on server"
    exit 1
  fi
fi

echo "==> Maintenance mode"
php artisan down --retry=60 || true

cleanup() {
  php artisan up || true
}
trap cleanup EXIT

echo "==> Running migrations"
php artisan migrate --force

echo "==> Rebuilding caches (no optimize:clear / cache:clear)"
php artisan config:clear
php artisan route:clear 2>/dev/null || true
php artisan view:clear
php artisan event:clear 2>/dev/null || true
php artisan config:cache
# Closure routes in routes/api.php — route:cache may fail; do not abort deploy
php artisan route:cache 2>/dev/null || echo "==> route:cache skipped (closure routes)"
php artisan view:cache
php artisan event:cache 2>/dev/null || true

echo "==> Linking public storage → ${PUBLIC_PATH}/storage"
# Split cPanel layout: app has no public/ (assets live in public_html).
# Do NOT run `php artisan storage:link` — public_path() points at a missing dir.
mkdir -p "${APP_PATH}/storage/app/public"
PUBLIC_STORAGE="${PUBLIC_PATH}/storage"
if [ -L "$PUBLIC_STORAGE" ] || [ -e "$PUBLIC_STORAGE" ]; then
  rm -rf "$PUBLIC_STORAGE"
fi
ln -sfn "${APP_PATH}/storage/app/public" "$PUBLIC_STORAGE"
ls -la "$PUBLIC_STORAGE" >/dev/null
echo "==> Storage link OK: ${PUBLIC_STORAGE} -> ${APP_PATH}/storage/app/public"

if php artisan list 2>/dev/null | grep -q 'queue:restart'; then
  php artisan queue:restart 2>/dev/null || true
fi

echo "==> Bringing application up"
php artisan up
trap - EXIT

# Recompress oversized originals in place, then backfill thumbnails (--thumbs runs
# products/categories/media thumbs). Manifest-based → later deploys only touch new uploads.
# Originals of replaced files are kept under storage/app/media-backup/<timestamp>.
echo "==> Optimizing images + thumbnails in background (storage/logs/media-optimize.log)"
nohup sh -c 'php -d memory_limit=1024M artisan media:optimize --backup --thumbs' \
  >> storage/logs/media-optimize.log 2>&1 < /dev/null &

echo "==> Post-deploy complete"
