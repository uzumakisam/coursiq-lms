# Coursiq LMS

[![License: Apache 2.0](https://img.shields.io/badge/License-Apache_2.0-blue.svg)](LICENSE)
[![Frontend build](https://github.com/Gowthamgolla/coursiq-lms/actions/workflows/frontend-check.yml/badge.svg)](https://github.com/Gowthamgolla/coursiq-lms/actions/workflows/frontend-check.yml)
[![Laravel tests](https://github.com/Gowthamgolla/coursiq-lms/actions/workflows/laravel-check.yml/badge.svg)](https://github.com/Gowthamgolla/coursiq-lms/actions/workflows/laravel-check.yml)
[![SDK checks](https://github.com/Gowthamgolla/coursiq-lms/actions/workflows/sdk-check.yml/badge.svg)](https://github.com/Gowthamgolla/coursiq-lms/actions/workflows/sdk-check.yml)

**[Try the live demo](https://coursiq-lms.leapingmill65.chatgpt.site)**

Sign in with ChatGPT to explore free courses, take quizzes and save your progress.
The demo runs a separate hosted edition with payments disabled.

Coursiq is an open-source learning management system development project with a
Laravel 12 API, SQLite local runtime, TanStack Start/React learner workspace,
and JavaScript SDK.

**Release candidate.** Local development is the default. The opt-in hosted
configuration requires HTTPS, email codes and a fresh database. See the
[deployment guide](deploy/README.md) for staging checks and payment setup.

## Run the local learner preview

Prerequisites: PHP 8.3 with SQLite, Composer 2, Node.js 22.12+ and Bun.

In a terminal, from a clone of this repository:

```sh
cd laravel
cp .env.example .env
touch database/database.sqlite
composer install
php artisan key:generate
php artisan migrate --seed
php artisan coursiq:demo
php artisan serve --host=127.0.0.1 --port=8000
```

Keep that server running. Copy the fresh fictional account credentials printed
by the demo command (do not commit or share them). In a second terminal, from
the repository root:

```sh
bun install --frozen-lockfile
bun run dev
```

Open **http://127.0.0.1:3000** and sign in. Search or browse the three demo
courses, enroll for free, read a lesson, and mark it complete. Progress is saved
in the local SQLite database. You can sign out and sign in again to see it.

The runtime binds to loopback only; do not expose it with a public tunnel or
proxy. Use the exact frontend address above because the API permits that origin only. The browser session token is held in memory, not browser storage.
Refreshing the page requires signing in again.

See [Laravel setup](laravel/README.md) for Windows instructions and scope.

## Tests

```sh
cd sdk && npm run check && npm test
cd ../laravel && composer test
```

The frontend workflow checks the build and a real Chromium learner flow
against a fresh isolated Laravel database. See the [development guide](CONTRIBUTING.md)
for reproducing the browser test.

## Repository layout

| Path | Contents |
|---|---|
| `src/` | React learner workspace, built with TanStack Start and Vite |
| `laravel/` | Laravel 12 local API, models, modules, migrations and tests |
| `sdk/` | Read-only API client, CLI, TypeScript declarations and tests |
| `docs/prd/` | Product requirements and planned roadmap |
| `docs/RELEASE_READINESS.md` | Remaining release blockers |

## Instructor and administrator workspaces

Run these commands from the Laravel directory after migrating and seeding.
Each prints a fresh fictional account. Keep the generated passwords private.

```sh
php artisan coursiq:demo --role=instructor
php artisan coursiq:demo --role=admin
```

Sign in as the instructor, open Instructor studio, create a draft with reading
lessons and two-option questions, then publish it. Sign in as a student and
enroll. After completing all lessons, pass the final quiz with at least 80%
to print a local completion certificate. Retries are allowed. The first passing
score and award identifier persist. The certificate has no external validation.
For existing demo databases, rerun the demo command to populate sample quizzes.

Administrators can search members, add student and instructor accounts, and
suspend or reactivate other users. Use fictional data only.

## Course editing and assessments

Unpublish a course to edit its title, description and text lessons. Lesson IDs
and progress are preserved. Instructors can choose INR or USD pricing during
creation and optionally set a quiz timer. A zero timer leaves the quiz untimed.
Stripe payments require separate server configuration. Inherited installer,
updater, self-registration and legacy payment routes remain disabled on the hosted API.

Development is managed in GitHub with standalone Vite, React, Tailwind,
TanStack Start and Nitro configuration. No Lovable account is required.

See [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md). Never use
real student records or payment credentials in this developer preview.

## License

Project code is licensed under [Apache License, Version 2.0](LICENSE). Third-party
dependencies retain their applicable licenses and notices.
