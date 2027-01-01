# Coursiq Laravel runtime (local development only)

This directory integrates the original modular API implementation into Laravel
12 with Sanctum, SQLite, migrations, and PHPUnit. It is **not production-ready**:
several legacy authentication, installer, payment, and enrollment controls require
security work. The API has a fail-closed middleware that rejects non-local
environments and non-loopback requests. Do not expose it through a public proxy or
deploy it with real accounts or payments.

## Requirements

- PHP 8.2+ with SQLite (pdo_sqlite), mbstring, XML, and other Laravel prerequisites.
- Composer 2.
- No MySQL or external services required for the local runtime.

## Installation (local clone)

From the repository root:

```sh
cd laravel
cp .env.example .env
touch database/database.sqlite
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

On Windows PowerShell use `Copy-Item .env.example .env` and create an empty
`database/database.sqlite` file if it does not exist. The application key is
generated locally; do not commit or share the `.env` file.

- Health check: `http://127.0.0.1:8000/up`
- Local installation status: `http://127.0.0.1:8000/api/v1/install/status`
- Developer client: [SDK documentation](../sdk/README.md), using
  `http://127.0.0.1:8000/api/v1` as the base URL.

No default admin credentials are created by the seeders. They populate
permission/role and plan definitions only. Do not use the incomplete installer
workflow for a real installation.

## Tests

Run `composer test` after the installation steps.
Feature tests use an isolated in-memory SQLite database with fictional records.
The GitHub Actions workflow performs dependency installation, migrations,
route registration, and the feature test suite in a fresh runner. The Composer
lock is generated as a CI artifact until the verified lock can be committed.

See the root [release-readiness checklist](../docs/RELEASE_READINESS.md) before
attempting a broader deployment.
