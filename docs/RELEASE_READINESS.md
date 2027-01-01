# Release readiness

## Evidence verified from the supplied source archive

- Base archive identifies snapshot `9dabcdf35079d05739d266177fde74eddfc583e3`.
- 36 PHP controller files, 43 model files, 48 migration files.
- 93 explicit HTTP route declarations; a count of definitions is not evidence
  that every route runs or is correctly authorized.
- 18 Laravel feature-test files, not executed in this environment.
- The original TanStack Start home route was a placeholder; a developer introduction now replaces it.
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

## Blocking issues before public hosting or real data

| Area | Finding / next step |
|---|---|
| Laravel runtime | Local-only Laravel 12 bootstrap, SQLite migration and CI test setup added. Verify all tests and commit the resolved Composer lock before claiming a reproducible release. |
| Authentication | Real TOTP verification and verified session/token state are unfinished. Do not expose the placeholder 2FA controller. Review token expiry and account verification. |
| Authorization | Review tenant-scoped and resource-scoped course/lesson access, including instructor ownership, unpublished content and paid enrollment restrictions. Tenant membership alone is not sufficient. |
| Payments | Integrate and test provider-specific verification and replay/idempotency handling. Review the direct enrollment and capture flows; do not use real funds until verified. |
| Installation/updating | Lock setup to a trusted operator, handle concurrency, and implement actual update verification/backup behavior. The current update manager records a result rather than proving an update occurred. |
| Frontend | The development-status introduction is not a course or dashboard UI. Build accessible screens tied to secured APIs. |
| Dependencies | Perform ecosystem vulnerability and license review of the frontend and a completed backend dependency tree. |
| Source history | Continue the security review beyond the preliminary text-diff scan, including binaries, other refs, confidential data, and dependency vulnerabilities. Rotate any exposed secrets promptly. |
| Licensing | Apache 2.0 selected by the project owner for the project code. Complete a third-party dependency and notice review before distributing a release; use the private reporting process in SECURITY.md. |

## Suggested release milestones

1. Complete a reproducible local runtime and test setup.
2. Demonstrate secure course catalog, enrollment and lesson reading.
3. Publish a truthful technical preview tagged from the actual tested commit.
4. Document actual usage, solicit feedback and maintain the project.
5. Consider applying for open-source programs based on genuine public activity
   and adoption; never treat the number of pre-existing private commits as
   evidence of past public usage.

The archive includes no Git history. Apply these files as new changes to a clone
of the real repository, after reviewing diffs. Never replace the repository
with a fresh history or change dates to imply development that did not occur.
