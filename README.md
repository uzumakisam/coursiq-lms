# Coursiq LMS

Coursiq is an LMS development project centered on modular Laravel APIs for course
management, authentication, roles, assessments, commerce, and multi-tenant
learning environments.

**Status: pre-release implementation pack, not a production-ready application.**

The repository contains a Laravel implementation pack and an initial TanStack
Start frontend scaffold; the frontend home page has not yet been implemented.
The API pack still needs integration into a complete Laravel application.
An experimental, independently testable JavaScript SDK is included.

## Repository layout

| Path | Contents |
|---|---|
| `laravel/app/` | Models, domain modules, actions, controllers, middleware |
| `laravel/routes/api.php` | Versioned API route definitions |
| `laravel/database/` | Migrations and seeders |
| `laravel/tests/Feature/` | Existing Laravel feature-test source |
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
This is a scaffold, not an existing student or instructor application. Frontend
build and runtime have not been verified as part of the SDK development work.

## Backend integration

See [Laravel implementation notes](laravel/README.md). The implementation pack
must be integrated into a Laravel 12 project with Sanctum, proper provider
registration, configuration, a database, and tests. No `composer.json`,
`artisan`, or application bootstrap is present in this archive.

## Contributing and development

Read [CONTRIBUTING.md](CONTRIBUTING.md) and
[release readiness](docs/RELEASE_READINESS.md). Do not rewrite published history
or remove Lovable sync metadata when integrating this update.

## License

No project-wide license has been selected in this archive. Do not assume that
this source may be redistributed. The project owner should review ownership
and third-party terms before publishing and choose an appropriate license.
