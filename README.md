# Coursiq LMS

[![License: Apache 2.0](https://img.shields.io/badge/License-Apache_2.0-blue.svg)](LICENSE)
[![Frontend build](https://github.com/uzumakisam/coursiq-lms/actions/workflows/frontend-check.yml/badge.svg)](https://github.com/uzumakisam/coursiq-lms/actions/workflows/frontend-check.yml)
[![Laravel tests](https://github.com/uzumakisam/coursiq-lms/actions/workflows/laravel-check.yml/badge.svg)](https://github.com/uzumakisam/coursiq-lms/actions/workflows/laravel-check.yml)
[![SDK checks](https://github.com/uzumakisam/coursiq-lms/actions/workflows/sdk-check.yml/badge.svg)](https://github.com/uzumakisam/coursiq-lms/actions/workflows/sdk-check.yml)

Coursiq is an LMS development project centered on modular Laravel APIs for course
management, authentication, roles, assessments, commerce, and multi-tenant
learning environments.

**Status: pre-release implementation pack, not a production-ready application.**

The repository contains a Laravel implementation pack and an initial TanStack
Start frontend with a project introduction and development-status page.
A local-only Laravel runtime integrates the API pack; security hardening and live deployment are still pending.
An experimental, independently testable JavaScript SDK is included.

## Repository layout

| Path | Contents |
|---|---|
| `laravel/app/` | Models, domain modules, actions, controllers, middleware |
| `laravel/routes/api.php` | Versioned API route definitions |
| `laravel/database/` | Migrations and seeders |
| `laravel/tests/Feature/` | Laravel feature tests and runtime smoke tests |
| `src/` | TanStack Start frontend scaffold |
| `sdk/` | Read-only API client, CLI, TypeScript declarations and tests |
| `docs/prd/` | Product requirements and planned roadmap |
| `docs/RELEASE_READINESS.md` | Current integration and release checklist |

## Try the SDK tests

Requires Node.js 20+. No dependencies or accounts are required for the SDK tests.

```sh
cd sdk
npm run check
npm test
node bin/coursiq.js --help
```

See [SDK documentation](sdk/README.md) for the API root, authentication, and
read-only client examples. Live use requires your own correctly integrated and
secured Laravel instance. The tests do not require live credentials or a database.

## Frontend scaffold

The original frontend uses Bun and a lockfile. Install its dependencies with
`bun install --frozen-lockfile`, then start the development server with `bun run dev`.
The introductory page is a developer preview, not a functioning student or instructor application. The frontend build passes GitHub Actions; interactive runtime and live Laravel integration remain unverified.

## Backend integration

See [local Laravel setup](laravel/README.md). GitHub Actions verifies migrations, route registration and 29 feature tests. The API runtime is intended only for local development with SQLite and fictional data. Do not expose it publicly: the existing legacy domain controls require further security review.

## Contributing and development

Read [CONTRIBUTING.md](CONTRIBUTING.md) and
[release readiness](docs/RELEASE_READINESS.md). Development is managed through GitHub;
no Lovable account is required to commit or review changes. The inherited Vite
configuration still uses the Lovable build plugin until a standalone build migration
can be verified. Preserve published Git history.

## Security

Report sensitive issues privately; see [SECURITY.md](SECURITY.md). Do not deploy this implementation pack with production student data.

## License

Coursiq LMS project code is licensed under the [Apache License, Version 2.0](LICENSE).
Third-party dependencies and incorporated materials retain their own applicable licenses and notices.
The license is not a statement of production readiness or a warranty.
