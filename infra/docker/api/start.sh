#!/bin/sh
# Local development: packages, key, migrations and demo data (sync.sh), then the
# queue worker, the scheduler and the web server.
set -e
cd /app
sh /docker/sync.sh
( while true; do php artisan queue:work --tries=3 --max-time=3600 >>/tmp/queue.log 2>&1; sleep 1; done ) &
# The sandboxes' own workers: the visitors' emails first, then the pool's seeding (SANDBOX_WORKERS of them).
i=0
while [ "$i" -lt "${SANDBOX_WORKERS:-4}" ]; do
    ( while true; do php artisan queue:work sandbox --queue=sandbox,sandbox-pool --sleep=1 --max-time=3600 >>/tmp/queue-sandbox.log 2>&1; sleep 1; done ) &
    i=$((i + 1))
done
# The scheduler: the lessons' minute sweep, and the sandboxes' hourly prune and pool.
( while true; do php artisan schedule:work >>/tmp/schedule.log 2>&1; sleep 1; done ) &
echo ""
echo "  Back office:  http://localhost:8100/admin   owner@demo.test / password"
echo "  Teacher area: http://localhost:8100/teach   nour@demo.test / password"
echo "  Family area:  http://localhost:8100/my      yousef.guardian@demo.test (or yousef@demo.test) / password"
echo ""
exec php artisan serve --host=0.0.0.0 --port=8000
