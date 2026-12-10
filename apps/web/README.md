# Web portal (Quran academy)

The Next.js portal for students, guardians and teachers. It covers sign-in, a home page for each area, the
family's Quran page, hifz map and homework, and the teacher's Quran exams, lesson and student Quran panels.
There is also a public certificate check at `/{locale}/certificates/{code}`. Arabic (RTL) is the default
locale and English is the second one. Both live in the path (`/ar/...`, `/en/...`).

The browser never talks to the API directly. Pages and Server Actions call the Laravel API at `/api/v1`
from the server (`src/lib/api/server.ts`). The API token is kept in an httpOnly cookie (`src/lib/auth.ts`).
The academy comes from the request's host (sent as `X-Forwarded-Host`). Locally it comes from `ACADEMY`,
sent as `X-Academy`.

## Run against the local API

The API (`apps/api`) must be running on `http://localhost:8100` with the demo data.

```sh
cd apps/web
npm install
API_INTERNAL_URL=http://127.0.0.1:8100 ACADEMY=demo npm run dev
```

Open http://localhost:3000. It redirects to `/ar/sign-in`. Sign in with a password using one of the demo
accounts (password `password`):

| Account                     | Area                           |
| --------------------------- | ------------------------------ |
| `yousef@demo.test`          | student: `/ar/family`          |
| `yousef.guardian@demo.test` | guardian: `/ar/family`         |
| `nour@demo.test`            | teacher: `/ar/teach`           |

Staff accounts are sent to the API's back office (`/admin`).

## Environment

| Variable                     | Default                 | What it does                                                                     |
| ---------------------------- | ----------------------- | -------------------------------------------------------------------------------- |
| `API_INTERNAL_URL`           | `http://127.0.0.1:8000` | Base URL of the Laravel app. The portal calls `${API_INTERNAL_URL}/api/v1/...`.  |
| `ACADEMY`                    | none                    | Academy slug sent as `X-Academy`. Use `demo` locally. Leave it unset in production, where the host decides. |
| `NEXT_PUBLIC_PRODUCT_NAME`   | `Rattil`                | Product name (Latin) for page titles and the footer. Read at build time.          |
| `NEXT_PUBLIC_PRODUCT_NAME_AR`| `رتّل`                  | Product name in Arabic. Read at build time.                                       |

The product name, colours and maker are in `src/lib/brand.ts`. Each academy's own name, logo and favicon
come from `GET /v1/branding`.

## Scripts

```sh
npm run dev        # next dev on :3000
npm run build      # production build (standalone output)
npm run start      # serve the build on :3000
npm run typecheck  # tsc --noEmit
npm run lint       # eslint
npm test           # vitest (unit tests, src/**/*.test.ts)
npm run e2e        # playwright: e2e/quran.spec.ts (needs the API, its E2eResetSeeder, and E2E_API_DIR)
```

`src/lib/api/schema.ts` is the API's generated OpenAPI types. Every `get`/`send` path is checked against
it at typecheck time. The Quran slice is documented in `../../openapi-quran.json`.

## Layout

- `src/app/[locale]/sign-in`: sign in with a password or a one-time code, plus the two-step check. Sign-out is a Server Action.
- `src/app/[locale]/family`: home, `quran`, `hifz`, `hifz/[page]`, `homework` (students and guardians; a guardian picks the child).
- `src/app/[locale]/teach`: home, `exams`, `exams/[exam]`, `lessons/[id]/quran`, `students/[enrollment]/quran`.
- `src/app/bff/*`: server routes the pages use. These cover the live socket's auth, an ended session, and handed-in files.
- `src/components/portal`: the shared frame, menus and footer.
- `messages/{ar,en}.json`: all UI text. The Arabic is Modern Standard Arabic.
