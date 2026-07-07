# 03 — RBAC, Authorization, Security Rules

## 1) Business Goal

Ensure all capabilities are permission-gated and auditable with tenant-aware access boundaries.

## 2) Authorization Layers

1. **Authentication layer** — identify user/session.
2. **Role resolution layer** — derive effective roles.
3. **Permission check layer** — enforce action-specific rights.
4. **Policy layer** — object-level checks (ownership, tenant, status).

## 3) Middleware Stack

- `auth:sanctum` (API) / session auth (web)
- `verified` (email verification when enforced)
- `ensure.user.active`
- `ensure.2fa.passed` for sensitive routes
- `can:<permission_code>` for permission gating
- `tenant.context` for SaaS mode

## 4) Permission Naming Convention

`<module>.<action>` examples:

- `users.view`
- `users.create`
- `users.update`
- `roles.manage`
- `courses.publish`
- `payouts.approve`

## 5) Role Baseline Matrix

## super_admin

- Full access across tenants (SaaS owner context only)

## admin

- Full tenant-scoped management except platform-level billing/licensing

## instructor

- Manage own courses, lessons, assessments, communications

## student

- Access own learning, profile, submissions, certificates

## 6) Policy Requirements

- `UserPolicy`: view/update rules by role and tenant
- `CoursePolicy`: ownership + moderation states
- `RolePolicy`: system roles immutable unless super_admin
- `ProfilePolicy`: user can update own profile; admin can moderate

## 7) Session & Device Security

- List active sessions with device metadata
- Revoke session by ID
- Revoke all sessions except current
- Force logout after password reset/security event

## 8) Audit Requirements

Must log:

- role assignment changes
- permission map changes
- failed 2FA attempts
- account suspensions/reactivations

## 9) Security Controls

- CSRF for web forms
- Rate-limit login/password endpoints
- CAPTCHA after configurable failed attempts
- Password breach checks optional at auth provider level

## 10) Acceptance Criteria

- No protected endpoint can be accessed without required permission.
- Tenant user cannot query another tenant’s records.
- Audit logs capture all authorization-sensitive actions.
