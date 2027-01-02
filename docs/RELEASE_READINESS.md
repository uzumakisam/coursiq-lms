# Release readiness

The hosted release candidate targets one server with a fresh SQLite database.
Use the [deployment guide](../deploy/README.md) for the environment, staging
checks, backup and rollback procedures. Keep public access off during staging.

## Scope and launch checks

| Area | Implemented | Verify before launch |
|---|---|---|
| Runtime | Opt-in HTTPS mode, explicit API route list, Nginx and PHP-FPM configuration | Verify DNS, TLS renewal, file permissions, storage capacity and recovery on the intended host. |
| Authentication | Interactive provisioning, one-hour tokens and emailed sign-in codes | Check real SMTP delivery and expiry. Arrange account recovery with the operator. Legacy TOTP accounts cannot sign in here. |
| Authorization | Tenant and enrollment checks, member management and suspension | Review tenant roles and exercise each role with isolated staging accounts. Keep legacy modules, installer and updater disabled. |
| Courses | Draft creation, text edits, publishing, progress, timed or untimed final quizzes and printable certificates | Test accessibility, mobile use and interrupted sessions. Certificates are internal records. |
| Billing | Optional Stripe Checkout with signed webhook and order matching | Run Stripe test mode against staging, reconcile duplicate events, and prepare refund, dispute and tax procedures before live charges. |
| Operations | CI and deployment templates | Verify restore, logging, alerts, privacy and retention settings, expected concurrency and dependency advisories. Review third-party license notices before distribution. |

## Historical baseline

The following observations relate to earlier snapshots. Use the current
[workflow runs](https://github.com/Gowthamgolla/coursiq-lms/actions) for current evidence.

## Evidence verified from the supplied source archive

- Base archive identifies snapshot `9dabcdf35079d05739d266177fde74eddfc583e3`.
- 36 PHP controller files, 43 model files, 48 migration files.
- 93 explicit HTTP route declarations; a count of definitions is not evidence
  that every route runs or is correctly authorized.
- 18 inherited Laravel feature-test files, plus a new runtime smoke-test file. GitHub Actions executed 29 tests with 158 assertions successfully on the runtime fix branch.
- The original TanStack Start home route was a placeholder. The local learner workspace now implements sign-in, catalog, free enrollment, lesson reading and saved progress.
- The original archive lacked a Laravel bootstrap, Composer manifest and Artisan entry point; this milestone adds them for local-only development.
- A preliminary filename and known credential-pattern scan of the extracted
  source showed no matches for the checked high-specificity secret patterns.
  The subsequent historical-diff scan is described below.

## New developer tooling

- Experimental read-only SDK for 11 existing API endpoints.
- Node CLI and TypeScript declarations.
- Local mock and real loopback HTTP tests (no Laravel dependency).
- GitHub Actions SDK syntax/test workflow and frontend build workflow (both succeeded on the branding branch).
- Local secret ignore patterns and root documentation.

## Preliminary history credential scan (2027-01-01)

Reviewed the available text diffs for 165 main-branch commits and 5 branding-branch commits for high-specificity credential patterns. The one match was an intentionally invalid URL in an SDK test. Two changed files did not have textual patches. No credential-like sensitive filenames were identified in those results. This is a pattern-based scan, not a guarantee: binary files, omitted/truncated patches, other refs and less-obvious credentials need review before distribution or deployment. Do not post any secret found; revoke and rotate it.
