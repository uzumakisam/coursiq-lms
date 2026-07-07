# Coursiq LMS — System Architecture PRD

## 1) Architecture Principles

- Modular monolith first, service-extractable later.
- API-first contracts for all core capabilities.
- Event-driven extension for notifications, analytics, integrations.
- Clean Architecture boundaries: Presentation → Application → Domain → Infrastructure.
- PSR standards and SOLID compliance.

## 2) Reference Stack

- Laravel 12, PHP 8.4+
- MySQL 8+
- Redis optional (cache/queue/session)
- Queue fallback: database driver
- Scheduler for cron-like jobs
- Blade + Alpine.js + Tailwind CSS

## 3) High-Level Components

1. **Web App Layer** (Blade views, controllers, form requests)
2. **API Layer** (REST + Mobile API)
3. **Application Layer** (use-cases/services)
4. **Domain Layer** (entities, policies, rules)
5. **Infrastructure Layer** (repositories, gateways, storage drivers)
6. **Module Runtime** (module registrar, migrations, providers)
7. **Integration Layer** (webhooks, payment providers, email/SMS)

## 4) Module Architecture

Each module contains:

- `routes/web.php`, `routes/api.php`
- `Http/Controllers`
- `Application/Services`
- `Domain/Models|Rules`
- `Infrastructure/Repositories|Drivers`
- `Policies`
- `database/migrations|seeders`
- `resources/views|lang`
- `config/module.php`

Module states:

- Installed
- Enabled
- Disabled
- Requires upgrade

## 5) Core Runtime Flows

## Request Lifecycle

1. Request hits route
2. Middleware stack (auth, verified, 2FA, permissions, tenant resolver)
3. Controller delegates to service/use-case
4. Service validates domain invariants, executes repository/driver operations
5. Domain events fired
6. Listeners/queued jobs process side-effects
7. Response rendered (HTML/JSON)

## Event-Driven Contracts

Events (examples):

- `UserRegistered`
- `CoursePublished`
- `EnrollmentCreated`
- `QuizSubmitted`
- `CertificateIssued`
- `PayoutProcessed`
- `TenantProvisioned`
- `ModuleInstalled`

Listeners should be idempotent and queue-safe.

## 6) Data Isolation Model

Modes:

- **Single-tenant self-hosted**: one organization context
- **SaaS multi-tenant**: tenant-aware data boundaries with `tenant_id`

Isolation controls:

- Global tenant scope middleware
- Tenant-bound repositories
- Storage path namespacing by tenant
- Domain/subdomain tenant resolver

## 7) API Architecture

- Versioned endpoints: `/api/v1/...`
- Token-based auth (Sanctum)
- Consistent response envelope
- OpenAPI spec generated per release
- Webhooks signed with HMAC

## 8) Scalability Patterns

- Read caching for catalog and CMS pages
- Queue offloading for heavy jobs (email, reports, media processing)
- Cursor pagination for high-volume endpoints
- DB indexing strategy per usage path
- Horizontal file storage abstraction (local/S3/R2)

## 9) Error Handling and Observability

- Central exception rendering by channel (web/api)
- Structured logs with request IDs
- Health dashboard (DB, queue, storage, scheduler, mail)
- Retry + dead-letter handling for failed jobs

## 10) Security Architecture

- CSRF protection on web forms
- XSS output encoding + strict upload sanitization
- Policy-driven authorization with RBAC
- 2FA and session controls
- Audit log for privileged actions

## 11) Extensibility Contracts

- Module service provider auto-discovery
- Hook points (events, filters, UI slots)
- Driver interfaces (payment, storage, video, notification)
- Upgrade-safe migration and seed contracts

## 12) Acceptance Criteria

- Core runs with DB queue and file cache on shared hosting.
- Module enable/disable works without editing core files.
- Tenant resolver consistently isolates data in SaaS mode.
- APIs are versioned and documented.
