# Coursiq LMS — Development Roadmap & Module Specifications PRD

## 1) Roadmap Strategy

Delivery is organized into six commercial phases to support rapid market entry and controlled platform hardening.

## 2) Phase 1 — MVP (Core LMS Commercial Launch)

## Business Goal

Release a production-ready self-hosted LMS that can be sold immediately.

## Included Features

- Authentication + RBAC
- Admin/Instructor/Student dashboards
- Course/Lesson/Curriculum
- Quiz + Assignment
- Checkout + coupons (core gateways)
- Basic reports
- CMS pages + blog
- Installer + license verification

## Success Criteria

- New customer can install and sell first course within 60 minutes.

## 3) Phase 2 — Pro

## Business Goal

Strengthen operations, engagement, and monetization depth.

## Included Features

- Standalone exams
- Live classes
- Certificates + marksheets
- Instructor payouts
- Messaging/discussion/calendar
- Media library + storage manager
- Translation manager + RTL
- Email templates

## Success Criteria

- Institutions can run full semester/batch workflows on platform.

## 4) Phase 3 — Enterprise

## Business Goal

Meet enterprise IT, security, and governance requirements.

## Included Features

- Advanced audit and compliance reports
- SSO module readiness
- Advanced role templates
- SLA-aware health monitoring
- Enhanced backup/restore
- API webhooks expansion

## Success Criteria

- Product passes enterprise procurement technical checklist.

## 5) Phase 4 — Marketplace Edition

## Business Goal

Enable multi-instructor marketplace economics and growth loops.

## Included Features

- Instructor storefronts
- Revenue split rules
- Affiliate system
- Marketplace moderation workflows
- Vendor analytics

## Success Criteria

- Platform owner can onboard 100+ instructors with governance controls.

## 6) Phase 5 — SaaS

## Business Goal

Launch tenant-isolated SaaS offering with recurring revenue model.

## Included Features

- Tenant provisioning and billing
- Domain/subdomain mapping
- Plan limits and usage metering
- Tenant branding and settings isolation
- Tenant storage isolation

## Success Criteria

- Tenants can self-onboard and manage own branded LMS instance.

## 7) Phase 6 — Coursiq AI Module

## Business Goal

Offer AI capabilities as independent premium add-on without changing core dependency footprint.

## Included Features (Module)

- AI-assisted content outline generation
- AI quiz and assignment draft suggestions
- Learner assistant/chat features
- AI analytics insights

Constraint: no AI dependency in core LMS runtime.

## 8) Required Module Specification Matrix

Each module below follows the same implementation template:

- Business Goal
- User Story
- Functional Requirements
- Non-Functional Requirements
- Data Model (tables/columns/indexes/FKs/relationships)
- API (endpoints/request/response/validation/auth/permissions)
- UI (purpose/components/buttons/forms/filters/tables/states/responsive/a11y)
- Security and Compliance requirements
- Success/Failure flows
- Notifications
- Edge cases
- Acceptance criteria
- Future enhancements

## Authentication Module

- Goal: secure identity lifecycle with optional 2FA and social auth.
- Key tables: users, social_accounts, user_sessions, login_attempts.
- Key APIs: register/login/verify/reset/session management.

## RBAC Module

- Goal: granular access governance by role and permission.
- Tables: roles, permissions, user_role, role_permission.
- APIs: role CRUD, permission assignment, role mappings.

## Dashboard Modules (Admin/Instructor/Student)

- Goal: role-specific insight and task acceleration.
- APIs: summary, charts, alert feeds.
- UI: widgets, drill-down links, configurable date filters.

## Course Management Module

- Goal: full course lifecycle from draft to publish.
- Tables: courses, categories, sections, lessons, prerequisites.

## Quiz/Assignment Module

- Goal: measurable learning outcomes through structured assessments.
- Tables: quizzes, questions, attempts, submissions, grades.

## Standalone Exam Module

- Goal: institution-grade timed examinations independent of courses.
- Tables: exams, exam_sections, exam_questions, exam_attempts.

## Live Classes Module

- Goal: synchronous instruction with attendance and reminders.
- Tables: live_classes, live_class_attendance.

## Certificate/Marksheet Module

- Goal: verifiable and downloadable credentials.
- Tables: certificate_templates, certificates, marksheet_templates, marksheets.

## Reviews/Wishlist/Notes/Discussion Module

- Goal: learner engagement and social proof.
- Tables: course_reviews, wishlist_items, student_notes, discussions.

## Notifications/Messaging/Calendar Module

- Goal: timely communication and scheduling.
- Tables: notifications, messages_threads/messages, calendar_events.

## Payment/Coupons/Payout Module

- Goal: reliable global monetization and settlement.
- Tables: orders, payments, coupons, instructor_earnings, payouts.

## Reports/Analytics Module

- Goal: actionable decision intelligence.
- APIs: enrollment trends, revenue cohorts, completion funnels.

## Media Library & Storage Manager Module

- Goal: unified file governance across local/S3/R2.
- Tables: media_files, storage_profiles, storage_usage.

## CMS/Blog/FAQ/Testimonials Module

- Goal: content marketing and trust building.
- Tables: pages, posts, faqs, testimonials, menus.

## Drag-Drop Page Builder Module

- Goal: no-code page creation with revision control.
- Tables: page_layouts, page_components, page_revisions.

## SEO Module

- Goal: technical and content-level search optimization.
- Tables: seo_meta, redirects, sitemap_cache.

## Translation/RTL Module

- Goal: multi-lingual global readiness.
- Tables: locales, translations, fallback_settings.

## Email Template Module

- Goal: branded transactional communication.
- Tables: email_templates, email_logs.

## Backup/Health/System Settings Module

- Goal: operational resilience and maintainability.
- Tables: backups, health_checks, settings.

## REST API/Webhooks/Mobile API Module

- Goal: ecosystem integration and mobile readiness.
- Tables: api_tokens, webhook_endpoints, webhook_deliveries.

## SaaS Multi-Tenancy/White Label Module

- Goal: isolated tenant operations with branded experiences.
- Tables: tenants, tenant_domains, tenant_plans, tenant_usage.

## Marketplace Edition Module

- Goal: many-instructor commerce with governance.
- Tables: instructor_stores, commissions, marketplace_policies.

## Affiliate System Module

- Goal: referral-led growth.
- Tables: affiliates, referral_links, referral_conversions, commissions.

## Subscription Plans Module

- Goal: recurring revenue packaging.
- Tables: plans, subscriptions, invoices, subscription_events.

## License Verification Module

- Goal: secure commercial distribution and update eligibility.
- Tables: licenses, activations, domain_bindings.

## Update Manager Module

- Goal: no-SSH safe product updates.
- Tables: update_history, update_packages, rollback_points.

## 9) Premium Module Contracts (Independent Installables)

## Coursiq AI

- Must install/enable independently.
- Uses separate config, migrations, permissions, and billing entitlement.
- Core must run when AI module absent.

## Marketplace

- Adds storefront and commission engines without changing core order contract.

## Mobile Apps

- Depends on mobile API package and push-notification adapters.

## Advanced Analytics

- Adds warehouse exports, advanced cohorts, predictive metrics.

## Enterprise SSO

- Adds SAML/OIDC providers and just-in-time provisioning.

## Video Hosting

- Adds transcoding workflow and secure playback URLs.

## SCORM

- Adds package import and SCORM/xAPI tracking layers.

## HR Training

- Adds org hierarchy, mandatory training rules, compliance workflows.

## Corporate Learning

- Adds manager dashboards, team assignments, skill pathways.

## Multi-Tenant SaaS (if sold separately)

- Adds tenant provisioning, billing, and domain mapping package.

## 10) Release Governance

- Semantic versioning (MAJOR.MINOR.PATCH)
- Migration compatibility checks before update
- Module dependency solver at install/upgrade time
- Public changelog and upgrade notes per release

## 11) Definition of Done (Global)

- Feature complete to PRD acceptance criteria.
- Automated test coverage for critical paths.
- API docs updated.
- Migration and rollback tested.
- Security and performance checks passed.
- User documentation updated.
