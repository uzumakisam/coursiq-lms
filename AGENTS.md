# Coursiq repository guidance

Development is managed in GitHub. Preserve published Git history; do not force
push or rewrite commits. Keep the main branch in a working state and use
focused pull requests for new work.

Run the SDK checks and frontend build before merging relevant changes. The
Laravel runtime is restricted to local development and tests; do not claim
production readiness or successful tests without CI evidence.

The frontend uses standalone TanStack Start/Vite tooling. Keep the Bun lockfile
consistent with package.json and verify the Chromium learner flow before merging
frontend behavior changes. Do not expose the local Vite proxy or Laravel API.

Do not commit credentials, real student records, or production data.
