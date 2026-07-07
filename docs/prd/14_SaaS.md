# Coursiq LMS — SaaS Multi-Tenancy & White Label PRD

## 1) Business Goal

Enable Coursiq LMS to run as a secure, tenant-isolated SaaS platform with independent branding, domains, billing, and operational controls.

## 2) Tenant Isolation Requirements

Each tenant has isolated:

- Users
- Courses
- Payments
- Storage
- Branding
- Domain
- Email settings
- Theme settings

## 3) Tenancy Model

- Single database with `tenant_id` scoping (default SaaS baseline)
- Optional database-per-tenant extension for enterprise plans

Tenant resolver precedence:

1. Custom domain match
2. Subdomain match
3. Explicit tenant context for admin backend

## 4) Functional Requirements

1. Tenant provisioning wizard
2. Subdomain + custom domain mapping
3. Plan subscriptions and usage limits
4. Tenant-level module activation
5. Tenant white-label controls (logo, colors, favicon, mail sender)
6. Tenant usage metering and overage handling

## 5) Data Tables

- `tenants`
- `tenant_domains`
- `tenant_plans`
- `tenant_subscriptions`
- `tenant_usage`
- `tenant_storage_settings`
- `tenant_mail_settings`
- `tenant_themes`
- `tenant_module_entitlements`

## 6) APIs

- `POST /api/v1/saas/tenants`
- `GET /api/v1/saas/tenants/{id}`
- `POST /api/v1/saas/tenants/{id}/domains`
- `POST /api/v1/saas/tenants/{id}/subscribe`
- `GET /api/v1/saas/tenants/{id}/usage`
- `PUT /api/v1/tenant/settings/branding`
- `PUT /api/v1/tenant/settings/theme`

## 7) Usage Limits

Configurable per plan:

- max_users
- max_courses
- max_storage_gb
- monthly_active_learners cap
- API quota

Enforcement:

- Soft warning at 80%
- Hard block at 100% with upgrade prompt (configurable)

## 8) UI Screens

## SaaS Super Admin Console

- Tenant list, status, MRR metrics, trial conversion chart, suspension actions.

## Tenant Onboarding

- Stepper: organization, domain, plan, payment, admin account.

## Tenant Branding Center

- Logo upload, color tokens, typography, email branding preview.

## 9) Security & Compliance

- Tenant-aware authorization middleware
- Cross-tenant query guards
- Storage path isolation by tenant prefix
- Tenant-specific data export/delete controls

## 10) Acceptance Criteria

- Cross-tenant data leakage is prevented by architecture and tests.
- Custom domains and subdomains route correctly.
- Plan limits and billing states enforce feature access.
