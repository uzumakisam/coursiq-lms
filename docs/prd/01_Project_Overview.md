# Coursiq LMS — Project Overview PRD

## 1) Product Identity

- **Product Name:** Coursiq LMS
- **Category:** Enterprise Learning Management System (Commercial Laravel Product)
- **Editions:**
  - Self-Hosted (One-time purchase)
  - SaaS (subscription)
  - Marketplace Edition
  - Enterprise Edition
  - Optional Premium Modules

## 2) Vision Statement

Build a globally sellable, enterprise-grade, modular LMS platform that is simple to deploy on shared hosting yet robust enough for multi-tenant SaaS, white labeling, marketplace operations, and future mobile ecosystems.

## 3) Problem Statement

Current LMS tools usually fail at least one of these constraints: easy shared-hosting deployment, modern commerce support, modular architecture, and long-term maintainability. Coursiq LMS solves this by combining:

- no-SSH installer and updater,
- enterprise security and RBAC,
- modular monetization and extensibility,
- API-first design for mobile/SaaS future.

## 4) Product Goals

1. **Commercial Readiness:** CodeCanyon-quality UX, installation, updates, and documentation.
2. **Scalability:** Support solo instructors through enterprise organizations.
3. **Monetization:** Native support for one-time, subscription, coupon, affiliate, and payouts.
4. **Extensibility:** Optional premium modules installable without core rewrites.
5. **SaaS Evolution:** Smooth transition from self-hosted to tenant-isolated SaaS.

## 5) Target Segments

- Individual instructors and coaches
- Coaching centers and training institutes
- Schools, colleges, universities
- Corporate L&D teams
- Online academies and content businesses

## 6) Commercial Packaging

## Core Product (Baseline)

- Authentication + RBAC
- LMS workflows (course, lesson, quiz, assignment, exams)
- Payments + coupons + payouts
- CMS + page builder + SEO
- Reports + analytics
- Installer + updater + backup + monitoring
- REST + Mobile API + webhooks

## Premium Modules (Independent)

- Coursiq AI
- Marketplace
- Mobile Apps
- Advanced Analytics
- Enterprise SSO
- Video Hosting
- SCORM
- HR Training
- Corporate Learning
- SaaS Multi-Tenant

## 7) Core Business KPIs

- Trial-to-paid conversion (SaaS)
- Gross transaction volume
- Instructor retention
- Course completion rate
- Monthly active learners
- Support ticket rate per 1,000 users
- Average deployment time from purchase to go-live
- Update adoption rate

## 8) User Personas

## Super Admin (Platform Owner)

- Manages system-wide settings, licensing, modules, themes, payment gateways, updates.

## Organization Admin

- Manages institution/tenant users, branding, plans, reports.

## Instructor

- Creates courses, assessments, live classes, certificates, tracks learner progress and payouts.

## Student/Learner

- Purchases/enrolls in courses, consumes lessons, submits assessments, tracks progress, earns certificates.

## Finance Manager

- Reconciles payments, refunds, payouts, tax reports.

## Support Staff

- Handles moderation, tickets, communication workflows.

## 9) Product Scope (In)

- Web-first LMS product built on Laravel stack
- Multi-gateway payment and instructor payout pipelines
- Course + exam ecosystems for academic and professional workflows
- White-label and localization support
- Tenant-ready architecture with storage/domain isolation

## 10) Product Scope (Out of Core)

- AI features in core (moved to premium Coursiq AI module)
- Native desktop applications
- Real-time proctoring hardware integration (future enterprise extension)
- Full ERP replacement (integrations instead)

## 11) Global Non-Functional Requirements

- **Availability:** 99.5% for SaaS target deployment
- **Response time:** p95 page responses < 400ms for cached reads on reference environment
- **Concurrency:** minimum 2,000 concurrent learners per mid-tier deployment
- **Security posture:** OWASP Top 10 mitigation baseline
- **Accessibility:** WCAG 2.1 AA baseline on learner/admin workflows
- **Maintainability:** modular boundaries + service contracts + event-driven extension points

## 12) Regulatory and Compliance Readiness

- GDPR data export/delete flows
- Cookie/privacy consent support
- Terms/Privacy document versioning
- Configurable tax/VAT fields and invoices
- Audit trails for privileged changes

## 13) Risks and Mitigations

1. **Shared-hosting variability** → environment checks + fallback modes + queue database driver support.
2. **Gateway regional restrictions** → modular gateway adapter interface.
3. **Module compatibility drift** → semantic versioning + dependency matrix + migration contract.
4. **SaaS migration complexity** → tenant-aware abstractions from day one.

## 14) Acceptance Criteria (Overview)

- Product installs from ZIP via browser wizard without SSH.
- Core LMS workflows executable end-to-end for admin/instructor/student roles.
- Payment, coupon, payout, and reporting workflows auditable.
- System supports multilingual + RTL + white-label branding.
- API docs cover all public endpoints with auth/validation/permissions.
- SaaS mode supports tenant isolation for users, courses, payments, and storage.

## 15) Future Enhancements

- Unified customer data platform (CDP) integrations
- Certification pathways and accreditation workflows
- Compliance learning packs and policy acknowledgment tracking
- Headless frontend SDK and embeddable widgets
