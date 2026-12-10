#!/bin/sh
# Production start: wait for Postgres, run new migrations as the owner role (the web container only: RUN_MIGRATIONS=1),
# cache config, routes and views, then run the given command (the web server, a worker, the scheduler or Reverb).
set -e
cd /app
until php -r 'exit(@fsockopen(getenv("DB_HOST"), (int) (getenv("DB_PORT") ?: 5432)) ? 0 : 1);'; do
    echo "Waiting for Postgres..."; sleep 2
done
if [ "${RUN_MIGRATIONS:-0}" = "1" ]; then
    php artisan migrate --database=pgsql_owner --force
    [ -e public/storage ] || php artisan storage:link
    php artisan filament:assets
    php artisan curriculum:quran --fetch --if-missing || echo "Quran text not fetched yet: run it again once the server reaches the internet."
fi
php artisan optimize
exec "$@"
