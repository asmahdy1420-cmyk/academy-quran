# Deploying Rattil

One Linux server with Docker runs everything: Caddy (https with automatic certificates), the portal (Next.js),
the API with its back office (Laravel on FrankenPHP), a queue worker, the scheduler, Reverb (the live lesson
board) and Postgres 17.

Nothing here has been deployed yet. **No domain is bought and nothing is pushed**: both wait for a go-ahead.

## Before the first start

1. A server (2 vCPU / 4 GB is enough to begin) with Docker and the compose plugin, ports 80 and 443 open.
2. Two DNS names pointing at it, for example `office.rattil.progma.tech` (back office and API) and
   `app.rattil.progma.tech` (portal). Caddy asks Let's Encrypt for both on first start.
3. The code on the server (a clone of this repository).

## First start

```bash
cd infra/deploy
cp .env.example .env            # fill in every empty value; use long random passwords
docker compose -f docker-compose.prod.yml --env-file .env build
docker compose -f docker-compose.prod.yml --env-file .env run --rm api php artisan key:generate --show   # paste into APP_KEY
docker compose -f docker-compose.prod.yml --env-file .env up -d
```

The `api` container runs the migrations (as the owner role), publishes Filament's assets and fetches the Quran
text once. Then create the academy and its owner:

```bash
docker compose -f docker-compose.prod.yml --env-file .env exec api php artisan tinker
```

(or, for a demo server, `php artisan db:seed --force`, which builds the demo academy `demo` with
`owner@demo.test / password`: never on a real academy's server). Set `PLATFORM_HOME_ACADEMY` to the academy's slug
and restart, so `https://OFFICE_HOST/admin` opens it directly.

## On a server whose nginx already holds ports 80 and 443

This is how Rattil runs on `rattil.progma.tech` (with `office.` and `app.` under it). Caddy stays off and the
API (8110), Reverb (8111) and the portal (3110) listen on the server's loopback only:

```bash
docker compose -p rattil -f docker-compose.prod.yml -f docker-compose.nginx.yml --env-file .env up -d --build
cp nginx/rattil.conf /etc/nginx/sites-available/rattil && ln -sf ../sites-available/rattil /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx
certbot --nginx --redirect -d rattil.progma.tech -d office.rattil.progma.tech -d app.rattil.progma.tech
```

The landing page is static: copy `apps/landing/` to `/var/www/rattil-landing/`.

## Updating

```bash
git pull
docker compose -f docker-compose.prod.yml --env-file .env up -d --build
```

Migrations run on the `api` container's start. Back up first:

```bash
docker compose -f docker-compose.prod.yml exec postgres pg_dump -U postgres rattil | gzip > rattil-$(date +%F).sql.gz
```

## Daily backups (as set up on rattil.progma.tech)

`/usr/local/bin/rattil-backup` dumps the `rattil` database from `rattil-postgres-1` to
`/var/backups/rattil/rattil-YYYY-MM-DD.sql.gz` and deletes dumps older than 14 days. `/etc/cron.d/rattil-backup`
runs it every day at 01:30 UTC; its log is `/var/log/rattil-backup.log`. To restore:

```bash
zcat /var/backups/rattil/rattil-YYYY-MM-DD.sql.gz | docker exec -i rattil-postgres-1 psql -U postgres -d rattil
```

The dumps sit on the same server: copy them off it too (or rely on Hostinger's weekly VPS backup).

## The public demo (rattil.progma.tech)

The landing page's "Try it yourself" section lists the demo accounts (password `password`). Two guards keep that safe:
`MAIL_ALLOWED_DOMAINS=progma.tech`, so a visitor can't make the server email strangers, and a nightly reset,
`/usr/local/bin/rattil-demo-reset` from `/etc/cron.d/rattil-demo-reset` at 02:00 UTC, which wipes visitors' changes
and seeds the demo afresh. Copies of both server scripts and their cron files are in `server/`. A real academy's
server must not run the reset.

## Self-serve sandboxes ("Try it yourself")

A visitor gives a name and an email on the landing page; the sandbox (a whole academy at `try-xxxx.<PLATFORM_DOMAIN>`
with an account per role) comes **by email only**. Each address gets one sandbox, ever (`sandbox_email_claims`, an
HMAC of the normalized address, kept after the sandbox is gone), and a sandbox works for exactly `SANDBOX_TTL_HOURS`
from when it was sent (using it never extends it). Before turning it on in production:

- a wildcard DNS record `*.<PLATFORM_DOMAIN>` to the server, and a wildcard certificate (certbot with a DNS
  challenge; Caddy needs its DNS plugin) with an nginx `server_name *.<PLATFORM_DOMAIN>` block like the office's;
- `PLATFORM_DOMAIN`, `CORS_ALLOWED_ORIGINS` (the landing's origin) and the `SANDBOX_*` values in `.env`;
- mail that reaches strangers: `MAIL_MAILER=smtp` with `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`,
  `MAIL_ENCRYPTION` (`tls` on 587, `ssl` on 465), `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME`, on a sending domain with SPF,
  DKIM and DMARC. The sandbox email is the platform's own and passes `MAIL_ALLOWED_DOMAINS`; every other message from
  inside a sandbox is still held back (`App\Mail\RecipientGuard`);
- Cloudflare Turnstile: a widget for the landing's domain in the Cloudflare dashboard; its site key in the landing
  page's `<meta name="rattil-turnstile">`, its secret as `TURNSTILE_SECRET_KEY` (and `TURNSTILE_HOSTNAMES` to pin the
  landing's host). Without the secret the check is skipped (a warning in the log);
- the `sandbox-worker` service (`SANDBOX_WORKERS` queue workers on the `sandbox` connection: the emails, then the
  pool's seeding), the scheduler (`sandbox:prune` hourly, `sandbox:pool` every ten minutes) and the migration
  (`sandbox_email_claims`, the contact encrypted). `SANDBOX_ENABLED=false` turns the endpoint off.

Sizing (measured locally, 16 cores, 100 requests in the same second): the requests themselves are cheap (all 100
answered 202 within 5 s); the work is the sandbox. Seeding one takes ~15 s of a worker, handing out a ready one ~1 s.
From a pool of 100 with 4 workers every email was out within 14 s (peak ~7 cores for those seconds, ~0.6 GB RAM for
the API); from a pool of 10 with 8 workers the last one took 3.5 min (~8 cores busy throughout). So keep
`SANDBOX_POOL_SIZE` at the burst you want to absorb (100), with 4 workers: the pool is re-seeded as it is used and every
`SANDBOX_POOL_MAX_AGE_HOURS` (100 sandboxes ≈ 25 worker-minutes and ~45 MB of database, ~0.45 MB each).

## Where things are

| Address | What |
|---|---|
| `https://OFFICE_HOST/admin` | academy back office (owner, supervisors) |
| `https://OFFICE_HOST/teach` | teachers |
| `https://OFFICE_HOST/my` | families and students |
| `https://OFFICE_HOST/api/v1` | the API (the portal and the mobile app) |
| `https://APP_HOST` | the portal |

The mobile app (`apps/mobile`) is built separately and points at `https://OFFICE_HOST/api` (see its README).
