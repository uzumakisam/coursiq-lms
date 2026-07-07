# 06 — Implementation Backlog (Auth + RBAC)

## Sprint 1 — Foundations

1. Create module skeleton and service providers.
2. Implement migrations for profiles and RBAC tables.
3. Seed default roles and permission catalog.
4. Build Eloquent models + relationships.

Definition of done:

- migrations run clean on fresh DB
- role/permission seeds idempotent

## Sprint 2 — Authentication Core

1. Register/login/logout APIs.
2. Email verification flow.
3. Forgot/reset password flow.
4. Profile auto-creation on registration.

Definition of done:

- integration tests for all auth endpoints
- profile row exists for every new user

## Sprint 3 — Security Hardening

1. 2FA enable/verify/disable endpoints and UI.
2. Login throttling and lockout policy.
3. Session list and revoke endpoints.
4. Audit logging for security events.

Definition of done:

- 2FA enforced on configured routes
- suspicious login events recorded

## Sprint 4 — RBAC Management

1. Role CRUD APIs and UI.
2. Permission sync APIs and UI.
3. User-role assignment APIs and UI.
4. Policy/middleware enforcement across protected endpoints.

Definition of done:

- unauthorized requests return 403 consistently
- role/permission updates reflected immediately

## Sprint 5 — Tenant Readiness & QA

1. Tenant-scoped uniqueness and authorization checks.
2. API documentation and Postman collection.
3. Load and security tests.
4. Release checklist and rollback plan.

Definition of done:

- no cross-tenant access in automated tests
- release notes + migration notes prepared

## Acceptance Test Matrix (Minimum)

- Register user → profile created automatically
- Login success/failure + lockout behavior
- Forgot/reset password success and token expiry handling
- Enable 2FA and enforce OTP on next login
- Create role, assign permissions, assign role to user
- Permission-denied checks for unauthorized roles
- Session revocation immediate effect

## Risks & Mitigations

1. Overly complex permission matrix → start with curated baseline and module grouping.
2. Tenant leakage in queries → enforce global scopes + policy checks + tests.
3. Social provider edge cases → adapter interface and provider-specific tests.
