#!/bin/sh
# Runs on every container start, before nginx/php-fpm. Safe to run again and again.
set -e
cd /var/www/html

# Queue/scheduler containers (MORCHED_ROLE=worker|scheduler) skip setup; the web container does it.
if [ "${MORCHED_ROLE:-web}" != "web" ]; then
  exit 0
fi

# The storage volume may start empty: recreate Laravel's folders.
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public storage/app/private

echo "[morched] waiting for the database..."
i=0
until php artisan db:show --counts >/dev/null 2>&1 || [ $i -ge 30 ]; do
  i=$((i + 1)); sleep 2
done

php artisan storage:link >/dev/null 2>&1 || true
php artisan morched:setup --no-interaction
php artisan config:cache
php artisan route:cache || true
php artisan view:cache || true
echo "[morched] ready (mode: ${MORCHED_MODE:-off})"
