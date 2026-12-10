# Rattil (رتّل): the mobile app

The Quran academy's app for students, guardians and teachers (Android, iOS, Web), in Flutter. Arabic (right to
left) by default, English available. It talks to the Laravel API at `/api/v1` (the Quran slice is described in
`../../openapi-quran.json`) and sends the academy's slug in the `X-Academy` header.

## Run it

```sh
flutter pub get        # also generates lib/core/l10n/gen from the ARB files
flutter run -d chrome  # or an emulator / simulator
```

Build-time settings (`--dart-define=NAME=value`):

| Name | Default | What |
|---|---|---|
| `API_BASE` | `http://localhost:8100/api` | The API's root; the app adds `/v1`. From the Android emulator use `http://10.0.2.2:8100/api`. |
| `ACADEMY` | (empty) | The academy the sign-in form starts with, e.g. `demo`. |
| `PRODUCT_NAME` / `PRODUCT_NAME_AR` | `Rattil` / `رتّل` | The product's name (`kProductName` in `lib/core/config.dart`). |

Against the local API: `flutter run -d chrome --dart-define=ACADEMY=demo`, then sign in with a demo account
(`yousef@demo.test` student, `yousef.guardian@demo.test` guardian, `nour@demo.test` teacher).

## What is in it

After signing in (academy, email, password; the authenticator's code when two-step sign-in is on), the area
follows the account's role:

- **Students and guardians**: Hifz (the map of the 604 pages and today's review), Mushaf (the coming lessons' shared
  mushaf and the mistakes notebook), Quran (plan, this week's portion, exams, certificates), More. A guardian picks
  which child the tabs show.
- **Teachers**: Lessons (each lesson's Quran portion to grade, and its mushaf), Students (each one's hifz map and
  notebook), More (the Quran exams they examine).

The Quran features (`lib/features/{quran,hifz,mushaf}`, and the recitation widgets under `homework` and
`teaching`) were copied from the LMS app; the core they need (API client, session, theme, shared widgets) was
copied from it too, with the same paths, and the rest of the LMS (billing, games, journey, chat…) left out.

## Strings

All wording is in `tool/strings.py` (Modern Standard Arabic and English); the Quran's rows are in
`tool/strings.quran.py`. After a change: `python3 tool/strings.py && flutter gen-l10n`.

## Checks

```sh
flutter analyze
flutter test
```

## Not done yet

- The brand fonts (Cairo, Plus Jakarta Sans) are named in the theme but their font files are not bundled: add the
  OFL `.ttf` files under `assets/fonts/` and declare them in `pubspec.yaml` (until then the platform's font shows).
- No push notifications (the LMS used Firebase); the app reloads on the live socket (`GET realtime`) instead.
- App icons and splash are Flutter's defaults.
- Package / bundle id: `tech.progma.rattil`.
