# Coursiq LMS — Laravel Auth + RBAC Spec Pack

This spec pack defines an implementation-ready **Authentication + Role-Based Access Control** module for Laravel 12.

## Deliverables

- `01_Module_Structure.md` — package/module layout and coding contracts
- `02_Database_and_Migrations.md` — tables, columns, indexes, FKs, migration order
- `03_RBAC_Authorization.md` — policies, gates, middleware, permission matrix
- `04_API_Contract.md` — endpoints, request/response bodies, validation, auth
- `05_UI_Screens_and_Flows.md` — admin/instructor/student auth UX details
- `06_Implementation_Backlog.md` — sprint-ready tasks and acceptance checklist

## Scope

- Included: Email/password auth, social auth adapters, email verification, 2FA, sessions, profiles, RBAC.
- Excluded: AI features, LMS course features, billing internals (covered by separate specs).
