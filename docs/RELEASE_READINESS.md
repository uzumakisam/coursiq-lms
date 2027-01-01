# Release readiness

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

## Blocking issues before public hosting or real data

| Area | Finding / next step |
|---|---|
| Laravel runtime | Local-only Laravel 12 bootstrap, SQLite migration and CI test setup added. The resolved Composer lock was generated in a passing CI run; the dependency tree is pinned. Public deployment remains blocked by the following security and product gaps. |
| Authentication | Real TOTP verification and verified session/token state are unfinished. Do not expose the placeholder 2FA controller. Review token expiry and account verification. |
| Authorization | Course/lesson ownership, published visibility, enrollment checks and direct paid-enrollment denial are implemented for the learner path. Review all remaining modules, tenant roles, notes, assessments and payment flows before public hosting. |
| Payments | Integrate and test provider-specific verification and replay/idempotency handling. Review the direct enrollment and capture flows; do not use real funds until verified. |
| Installation/updating | Lock setup to a trusted operator, handle concurrency, and implement actual update verification/backup behavior. The current update manager records a result rather than proving an update occurred. |
| Frontend | The local learner flow is implemented; studio draft creation, publishing, member administration and final quizzes are available locally. Existing-course editing, timed exams and broader accessibility checks remain. Verify the browser test in CI. |
| Dependencies | Perform ecosystem vulnerability and license review of the frontend and a completed backend dependency tree. |
| Source history | Continue the security review beyond the preliminary text-diff scan, including binaries, other refs, confidential data, and dependency vulnerabilities. Rotate any exposed secrets promptly. |
| Licensing | Apache 2.0 selected by the project owner for the project code. Complete a third-party dependency and notice review before distributing a release; use the private reporting process in SECURITY.md. |

## Suggested release milestones

1. Local runtime and test setup implemented; review dependency audit and verify a clean install from the committed lock.
2. Verify the local free-course learner path end to end; complete broader authorization before public hosting.
3. Publish a truthful technical preview tagged from the actual tested commit.
4. Document actual usage, solicit feedback and maintain the project.
5. Consider applying for open-source programs based on genuine public activity
   and adoption; never treat the number of pre-existing private commits as
   evidence of past public usage.

The archive includes no Git history. Apply these files as new changes to a clone
of the real repository, after reviewing diffs. Never replace the repository
with a fresh history or change dates to imply development that did not occur.
