# Coursiq repository guidance

Development is managed in GitHub. Preserve published Git history; do not force
push or rewrite commits. Keep the main branch in a working state and use
focused pull requests for new work.

Run the SDK checks and frontend build before merging relevant changes. The
Laravel directory is not a complete deployable application; do not claim
that its tests were executed unless an integrated Laravel runtime was used.

The inherited Vite build uses a Lovable adapter. Its removal requires a
verified standalone migration; do not change dependency versions or remove
build configuration blindly. GitHub development does not require using a
Lovable account.

Do not commit credentials, real student records, or production data.
