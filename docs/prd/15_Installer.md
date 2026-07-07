# Coursiq LMS — Installer & Updater PRD

## 1) Business Goal

Deliver zero-CLI installation and updates suitable for shared hosting and non-technical buyers.

## 2) Installation Requirements

No SSH, Composer, Artisan, Docker, or Node.js commands after package build.

Workflow:

1. Upload ZIP
2. Extract
3. Visit `/install`
4. Complete wizard
5. System ready

## 3) Installer Functional Requirements

1. Environment checks
   - PHP version/extensions
   - Writable directories
   - DB connectivity check
2. Database setup
   - Host, port, name, user, password
3. Admin account creation
4. Mail configuration
5. Storage selection (Local/S3/R2)
6. Optional demo data install
7. Automatic `.env` creation
8. Automatic app key generation
9. Storage symlink creation
10. Migration + seeder execution
11. Cache/config optimization

## 4) Installer Data/Flags

- `install_locks` table or filesystem lock (`storage/installed`)
- `system_meta` keys for installed version/build/channel

## 5) Updater Functional Requirements

Admin uploads update ZIP; system:

1. Validates package signature/version compatibility
2. Enters maintenance mode
3. Optional DB backup
4. Applies file patch/update
5. Runs migrations
6. Clears and rebuilds caches
7. Exits maintenance mode
8. Stores update history

## 6) UI Screens

## Installer Wizard

- Steps: Welcome, Requirements, Database, Admin, Mail, Storage, Demo, Summary, Install.
- States: in-progress log stream, success summary, actionable error details.

## Update Manager

- Upload form, compatibility report, backup toggle, update progress timeline, rollback instructions.

## 7) Security Requirements

- Installer disabled after successful install.
- Update packages signed and integrity-checked.
- Sensitive config never echoed in UI logs.

## 8) Shared Hosting Compatibility

- Queue fallback: database
- Cache fallback: file
- Scheduler guidance via cPanel cron command snippet

## 9) Acceptance Criteria

- Fresh install and update complete entirely via browser.
- Works on cPanel/DirectAdmin/shared hosting and VPS without Redis/Supervisor.
