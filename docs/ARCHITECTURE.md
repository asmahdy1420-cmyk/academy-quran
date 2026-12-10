# Architecture: the standalone Quran product

The Quran module came out of the Academy LMS unchanged (`apps/api/modules/Quran`). To run on its own it needs
the platform pieces it calls. Rather than edit the module, the product gives it a **lite kernel**: small modules
with the platform's own namespaces, contracts and table columns, holding only what the Quran uses.

```
apps/api
├── modules/Quran            the product (unchanged from LMS 84aca260)
├── modules/SharedKernel     copied whole: tenancy + RLS, abilities, plans, time, audit, realtime, health
├── modules/Platform         lite: academies, plans and subscriptions, branding, the academy:create command
├── modules/Identity         lite: users, roles and the ability matrix, Sanctum sign-in for the apps
├── modules/People           lite: student profiles, guardians, the family view
├── modules/Catalog          lite: subjects (kind "quran", track hifz/…)
├── modules/Curriculum       lite: programs, versions, nodes (levels and lessons)
├── modules/Enrollment       lite: a student's course with a teacher
├── modules/Scheduling       lite: lessons, halaqat (groups), seats, attendance and the minute sweep
├── modules/Learning         lite: lesson reports, homework and submissions, progress and roadmap
├── modules/Communication    lite: in-app inbox and bell (no email/WhatsApp/push sending)
├── modules/Classroom        lite: the class page, each teacher's own meeting link (Zoom/Meet), join tracking
└── app/                     panels (admin, teach, my), the office screens, AddPerson, demo seeders
```

## How the pieces fit

- **One database, many academies.** Postgres 17 with row-level security, as in the platform: the app connects as
  `lms_app`, migrations run as `lms_owner`, platform-wide code uses `lms_platform`. `ResolveTenant` picks the
  academy from the host (`{slug}.{domain}`), the `X-Academy` header (the app), a token, or `PLATFORM_DEV_ACADEMY`
  locally.
- **Migrations** of the lite modules are numbered `0001_01_01_0003x0`, so they run before the Quran's own
  (`2027_*`), which alter `homework` and `learning_settings`.
- **Lessons and attendance.** A course (`EnrollStudent`) or a halaqa (`CreateGroup` + `JoinGroup`) books weekly
  lessons; a clash with the teacher's or the student's other lessons is skipped, never double-booked (a gist
  exclusion on `session_participants.block_period`). Lessons happen on the teacher's own meeting link: the class page
  opens it through `/class/{id}/go`, which records the join. Every minute `lessons:sweep` closes lessons 10 minutes
  after their end: no teacher → needs review; teacher but no student → student absent; else held. The office closes
  the rest from Lessons.
- **After a lesson** `SessionFinalized` opens the teacher's report (Learning), where the Quran module adds its
  portion, mistakes and the hifz map.
- **Live updates** use Postgres `pg_notify('lms_live', …)` → Reverb, as in the platform (bell, homework, inbox).

## What was left out (and how)

| Platform feature | In this product |
|---|---|
| Billing, credits, payroll, CRM, site, support, privacy, safeguarding, messaging, games, announcements, import | Not here |
| LiveKit video rooms and recordings | Each teacher's own Zoom/Meet link (`ClassroomSettings::PROVIDERS = ['external']`) |
| Practice games, journeys, stars, AI report drafts | Contracts kept, behaviour stubbed (`NoLearningQuran`, `voice_draft: false`) |
| Email/WhatsApp/push delivery | Inbox and bell only; device registration answers 202 |
| Platform console (`/console`) | `php artisan academy:create` |
| Consent flows for minors | Guardians are linked without asking consent |

## Panels

| Path | Who | Screens |
|---|---|---|
| `/admin` | owner, admin | Students, Teachers, Lessons, Halaqat + the Quran screens (students' hifz, programs, exams, certificates, settings) |
| `/teach` | teachers | My lessons (and meeting link), reports and homework, Quran lessons and students' hifz |
| `/my` | students, guardians | Home, hifz review and mushaf, mistakes notebook, reports, homework |

The JSON API for the apps is under `/api/v1` (Learning, Quran, notifications, sign-in).

## Rattil's own endpoints

Besides the modules' routes, `apps/api/routes/api.php` (mounted under `api/v1` by `AppServiceProvider`) serves
what the portal and the app ask around everything else: `branding` (public), `family/learners`, `family/lessons`
(a learner's upcoming or past lessons, with a signed class page link from 10 minutes before the start),
`teacher/lessons` (a teacher's days, with their count and minutes), `realtime` and `realtime/auth`
(`app/Http/Api`, tested in `tests/Feature/Standalone/AppApiTest.php`). Signing in by a one-time code and two-step
sign-in are not in Rattil yet: the portal offers the password only.

## Self-serve sandboxes

The landing page's "Try it yourself" calls `POST /api/v1/public/sandbox` (no sign-in, no academy; `app/Sandbox`,
`config/sandbox.php`). It hands out an academy of the visitor's own (`academies.is_sandbox`), filled by the same
`DemoAcademySeeder` as the fixed `demo` (which is never a sandbox), at `try-xxxx.{PLATFORM_DOMAIN}`, its accounts at
`{key}@try-xxxx.sandbox.test`. The office, a teacher, a guardian and a student get passwords of their own and each a
signed one-click link (`/sandbox/enter`: that academy and role only, good once, 15 minutes) that ends whatever session
the browser had there and lands on the role's panel. The answer also carries an access token (kept only as its
sha256): `POST /api/v1/public/sandbox/enter {token, role}` gives a fresh link any time, so the landing page keeps the
sandbox in `localStorage` and signs in as any role on each click. Inside a sandbox, whoever is signed in or entered it
(an encrypted cookie) switches role in one click from the banner, the sign-in pages and the wrong-account page
(`POST /sandbox/switch/{role}`, `App\Sandbox\SandboxSignIn`). Seeding takes seconds,
so `FillSandboxPool` keeps `SANDBOX_POOL_SIZE` ready (scheduled `sandbox:pool`, and after each claim). Abuse: a hidden
field, `SANDBOX_RATE_PER_HOUR` per address, `SANDBOX_MAX_LIVE` alive at once.

`ResolveTenant` refuses a sandbox nobody used for `SANDBOX_TTL_HOURS` (410 and a page back to the landing; the same
for a deleted sandbox's host) and moves `sandbox_last_access_at` on any signed-in request (panels, API, portal; at
most once a minute). `sandbox:prune` (hourly) deletes expired sandboxes: every tenant table's rows as `lms_owner`
with the academy set for RLS (the audit log's append-only trigger off inside that one transaction), the academy and
its files. Inside a sandbox no mail leaves (`RecipientGuard`), the recitation check uses the demo speech engine, and
every panel page carries a banner; there are no payments, SMS or paid video in Rattil to switch off.

## Courses: pause and resume

`EnrollmentApi::pause/resume/activate` are a lite version of the platform's: a pause (first and last day included,
up to 120 days) freezes the Quran plan and refuses exams on those days; its lessons stay as they are, for the office
to cancel or keep.

## Sessions

Web sign-ins use the `file` session driver: the `sessions` table is the lessons' table, and the platform kept its web
sessions in Redis. On one server that is enough (the files are on the storage volume); with more than one web
container, move them to Redis.
