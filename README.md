# Rattil (رتّل)

A platform for Quran academies and memorization circles (halaqat), in Arabic (right to left) and English. It
follows each student's hifz page by page, gives the teacher and the student a shared mushaf in the lesson (marks on a
word go to the student's mistakes notebook), writes the lesson's report in a minute, plans the daily review, books
exams, and issues certificates that anyone can verify.

Made by Progma Tech. It started as the Quran module of the Academy LMS platform (commit `84aca260`) and now runs on its
own with a small core of its own (see [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md); how it was taken out is in
[docs/EXTRACTION.md](docs/EXTRACTION.md)).

| Folder | What |
|---|---|
| `apps/api` | Laravel 13 API and the three Filament panels: the academy's office (`/admin`), teachers (`/teach`), families (`/my`), and the lesson page with the shared mushaf (`/class/{lesson}`) |
| `apps/web` | Next.js portal for students, families and teachers |
| `apps/mobile` | Flutter app (Android, iOS, Web) |
| `apps/landing` | Static landing page, Arabic and English |
| `brand` | The icon |
| `infra/docker` | Local development (`docker-compose.yml`) |
| `infra/deploy` | Production: compose, Caddy, Dockerfiles and the [deploy guide](infra/deploy/README.md) |

## Run it locally

```bash
docker compose -p quran up
```

The first start installs packages, builds the database with a demo academy, and fetches the Quran text (Tanzil).
Then:

| Where | Who | Sign in |
|---|---|---|
| http://localhost:8100/admin | the academy's office | `owner@demo.test` / `password` |
| http://localhost:8100/teach | a teacher | `nour@demo.test` / `password` |
| http://localhost:8100/my | a guardian (or the student `yousef@demo.test`) | `yousef.guardian@demo.test` / `password` |

Your own sandbox academy (as a visitor of the landing page gets one): serve `apps/landing` (for example
`python3 -m http.server 8130 --directory apps/landing`), open http://localhost:8130, and in "جرّب بنفسك" give a name
and an email. The sandbox comes by email only: locally every message lands in Mailpit at http://localhost:8145
(nothing leaves the machine). Its button opens the landing page with the roles (`#try&t=…`), and each role's link goes
straight in at `http://try-xxxx.localhost:8100`. One sandbox per email address, ever; it works for exactly 24 hours
from when it was sent, then it is refused and deleted (`php artisan sandbox:prune`). Turnstile uses Cloudflare's
public test keys locally.

The portal: `cd apps/web && npm install && API_INTERNAL_URL=http://localhost:8100 ACADEMY=demo npm run dev`.
The app: see [apps/mobile/README.md](apps/mobile/README.md).

## Tests

```bash
docker compose -p quran run --rm --no-deps -T api ./vendor/bin/pest          # API: 153 tests
cd apps/web && npm test && npm run typecheck && npm run lint                    # portal: 111 tests
cd apps/mobile && flutter analyze && flutter test                               # app: 76 tests
```
