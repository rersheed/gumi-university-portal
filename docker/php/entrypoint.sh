#!/usr/bin/env bash
# First-run setup for the app container: dependencies, .env, key, database, demo data.
set -e
cd /var/www/html

if [ ! -f .env ]; then
  cp .env.example .env
  echo "Created .env from .env.example"
fi

if [ ! -f vendor/autoload.php ]; then
  echo "Installing PHP dependencies (first run takes a few minutes)…"
  composer install --no-interaction --prefer-dist
fi

if ! grep -q '^APP_KEY=base64' .env; then
  php artisan key:generate --force
fi

echo "Waiting for MySQL…"
for i in $(seq 1 60); do
  if php -r "new PDO('mysql:host=${DB_HOST:-mysql};port=${DB_PORT:-3306}', '${DB_USERNAME:-gumi}', '${DB_PASSWORD:-secret}');" 2>/dev/null; then
    break
  fi
  sleep 2
done

php artisan migrate --force

# Seed once: structure, fee rules and demo accounts (demo data is skipped when APP_ENV=production).
FACULTIES=$(php -r "try { \$p = new PDO('mysql:host=${DB_HOST:-mysql};port=${DB_PORT:-3306};dbname=${DB_DATABASE:-gumi_portal}', '${DB_USERNAME:-gumi}', '${DB_PASSWORD:-secret}'); echo \$p->query('SELECT COUNT(*) FROM faculties')->fetchColumn(); } catch (Throwable \$e) { echo 0; }")
if [ "$FACULTIES" = "0" ]; then
  echo "Seeding the database…"
  php artisan db:seed --force
fi

mkdir -p storage/app/private storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
