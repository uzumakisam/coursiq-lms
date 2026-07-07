# Coursiq LMS — Admin Dashboard & Operations PRD

## 1) Business Goal

Provide super admins with full operational control over users, content moderation, monetization, system settings, and platform health.

## 2) User Story

As an admin, I need a centralized command center to manage all LMS functions, monitor business performance, and resolve operational issues quickly.

## 3) Functional Requirements

1. Dashboard KPIs (revenue, enrollments, active learners, completion rate).
2. User administration with role assignment and account controls.
3. Course moderation and publishing workflows.
4. Payment/order management (refund, dispute notes, transaction logs).
5. Payout approvals and history.
6. CMS controls and content moderation.
7. System configuration (branding, mail, storage, gateways, localization).
8. Health monitor + backup manager + update manager access.

## 4) Non-Functional Requirements

- Dashboard renders under 2s with cached aggregates.
- All privileged actions logged in audit trail.
- RBAC checks for every action endpoint.

## 5) Data Model (Admin-Relevant)

- `activity_logs`
- `audit_logs`
- `settings`
- `orders`, `payments`, `refunds`
- `payout_requests`, `instructor_earnings`
- `health_checks`, `backups`, `update_history`

## 6) API Endpoints

- `GET /api/v1/admin/dashboard/summary`
- `GET /api/v1/admin/dashboard/charts?range=30d`
- `GET /api/v1/admin/users`
- `PATCH /api/v1/admin/users/{id}/status`
- `GET /api/v1/admin/courses/pending`
- `PATCH /api/v1/admin/courses/{id}/moderation`
- `GET /api/v1/admin/orders`
- `POST /api/v1/admin/orders/{id}/refund`
- `GET /api/v1/admin/payouts/requests`
- `PATCH /api/v1/admin/payouts/{id}`
- `GET /api/v1/admin/settings/{group}`
- `PUT /api/v1/admin/settings/{group}`

Validation:

- Numeric monetary values > 0 where applicable
- Status transitions constrained by state machine
- Refund amounts <= paid amount

## 7) Admin UI Screens

## Admin Home Dashboard

- Purpose: executive snapshot and operational alerts.
- Components: KPI cards, revenue/enrollment charts, pending approvals list, system status widgets.
- Filters: date range, tenant (SaaS super-admin), course category.
- Empty state: first-day onboarding checklist.
- Error state: partial widget fallback with retry.

## User Management

- Components: advanced filters (role/status/tenant/date), table with bulk actions.
- Actions: activate/suspend, reset password link, assign roles, impersonation (optional enterprise).

## Course Moderation

- Components: pending list, diff view (before/after edits), approve/reject actions with comments.

## Financial Console

- Components: orders/payments table, gateway filter, export CSV, refund modal.

## Settings Suite

- Tabs: General, Branding, Auth, Email, Storage, Payment, Localization, SEO, API, Security.

Responsive behavior:

- Desktop-first data tables; mobile collapses to card list with quick actions.

## 8) Permissions

- `admin.dashboard.view`
- `admin.users.manage`
- `admin.courses.moderate`
- `admin.finance.manage`
- `admin.settings.manage`
- `admin.system.manage`

## 9) Success Flow (Refund)

1. Admin opens order.
2. Selects refundable line items/amount.
3. Confirms reason.
4. Gateway refund API called.
5. Status updated + customer notified + audit logged.

## 10) Failure Flow (Payout Approval)

- Validation fails due to missing payout account → request returned to instructor with reason.

## 11) Edge Cases

- Partially captured payments.
- Order paid via offline proof pending verification.
- Role removal causing permission orphan checks.

## 12) Notifications

- New instructor verification request
- High failed payment rate alert
- Backup failure alert
- Update available alert

## 13) Acceptance Criteria

- Admin can perform all operational workflows without CLI access.
- Every destructive action requires confirmation and is audited.
- Dashboard handles >1M row aggregates with cached summaries.

## 14) Future Enhancements

- Custom admin widgets builder
- SLA dashboard and support queue integration
