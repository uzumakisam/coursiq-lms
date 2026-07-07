# 02 — Database & Migrations (Profiles + RBAC)

## 1) Migration Order

1. `users` enhancements (if base table already exists)
2. `profiles`
3. `roles`
4. `permissions`
5. `role_user` (pivot)
6. `permission_role` (pivot)
7. `user_security_settings`
8. `user_sessions` (if custom table)
9. `social_accounts`
10. `login_attempts`

## 2) Tables

## `users` (existing + enhancements)

- `id` BIGINT UNSIGNED PK
- `tenant_id` BIGINT UNSIGNED NULL INDEX
- `first_name` VARCHAR(100)
- `last_name` VARCHAR(100)
- `email` VARCHAR(191)
- `phone` VARCHAR(30) NULL
- `password` VARCHAR(255)
- `status` ENUM('active','pending','suspended') DEFAULT 'pending'
- `email_verified_at` TIMESTAMP NULL
- `last_login_at` TIMESTAMP NULL
- `preferred_locale` VARCHAR(10) DEFAULT 'en'
- `timezone` VARCHAR(50) DEFAULT 'UTC'
- `remember_token` VARCHAR(100) NULL
- timestamps + softDeletes

Indexes:

- UNIQUE (`tenant_id`, `email`) for SaaS mode
- INDEX (`tenant_id`, `status`)

## `profiles` (required by your decision)

- `id` BIGINT UNSIGNED PK
- `user_id` BIGINT UNSIGNED UNIQUE
- `tenant_id` BIGINT UNSIGNED NULL INDEX
- `username` VARCHAR(80) NULL
- `display_name` VARCHAR(120) NULL
- `avatar_path` VARCHAR(255) NULL
- `bio` TEXT NULL
- `website_url` VARCHAR(255) NULL
- `preferences_json` JSON NULL
- timestamps

Foreign Keys:

- `user_id` → `users.id` ON DELETE CASCADE

Indexes:

- UNIQUE (`tenant_id`, `username`) where username present

## `roles`

- `id` BIGINT UNSIGNED PK
- `tenant_id` BIGINT UNSIGNED NULL
- `name` VARCHAR(80)
- `slug` VARCHAR(100)
- `description` VARCHAR(255) NULL
- `is_system` BOOLEAN DEFAULT 0
- timestamps

Constraints:

- UNIQUE (`tenant_id`, `slug`)

## `permissions`

- `id` BIGINT UNSIGNED PK
- `module` VARCHAR(80)
- `action` VARCHAR(80)
- `code` VARCHAR(120) UNIQUE (e.g., `courses.create`)
- `description` VARCHAR(255) NULL
- timestamps

## `role_user`

- `role_id` BIGINT UNSIGNED
- `user_id` BIGINT UNSIGNED
- timestamps

Constraints:

- UNIQUE (`role_id`, `user_id`)
- FK role_id → roles.id (cascade)
- FK user_id → users.id (cascade)

## `permission_role`

- `permission_id` BIGINT UNSIGNED
- `role_id` BIGINT UNSIGNED
- timestamps

Constraints:

- UNIQUE (`permission_id`, `role_id`)
- FK permission_id → permissions.id (cascade)
- FK role_id → roles.id (cascade)

## `user_security_settings`

- `id` BIGINT UNSIGNED PK
- `user_id` BIGINT UNSIGNED UNIQUE
- `two_factor_enabled` BOOLEAN DEFAULT 0
- `two_factor_secret_encrypted` TEXT NULL
- `two_factor_recovery_codes_encrypted` TEXT NULL
- `force_password_change` BOOLEAN DEFAULT 0
- `password_changed_at` TIMESTAMP NULL
- timestamps

## `social_accounts`

- `id` BIGINT UNSIGNED PK
- `user_id` BIGINT UNSIGNED
- `provider` VARCHAR(40)
- `provider_user_id` VARCHAR(191)
- `provider_email` VARCHAR(191) NULL
- `access_token_encrypted` TEXT NULL
- `refresh_token_encrypted` TEXT NULL
- `expires_at` TIMESTAMP NULL
- timestamps

Constraints:

- UNIQUE (`provider`, `provider_user_id`)
- INDEX (`user_id`, `provider`)

## `login_attempts`

- `id` BIGINT UNSIGNED PK
- `email` VARCHAR(191) NULL
- `ip_address` VARCHAR(45)
- `fingerprint` VARCHAR(191) NULL
- `status` ENUM('success','failed','locked')
- `reason` VARCHAR(191) NULL
- `attempted_at` TIMESTAMP

Indexes:

- INDEX (`email`, `attempted_at`)
- INDEX (`ip_address`, `attempted_at`)

## 3) Auto-Create Profile on Signup

Implementation options:

1. Domain event listener (preferred in Laravel module architecture):
   - On `UserRegistered`, create profile row transactionally.
2. Database trigger (optional compatibility mode):
   - Trigger on users insert to create minimal profile.

Recommendation: keep business logic in Laravel listener, with optional SQL trigger fallback for data integrity.

## 4) Seed Data

- Seed default roles: `super_admin`, `admin`, `instructor`, `student`
- Seed permission catalog
- Seed role-permission mapping for baseline access

## 5) Migration Acceptance Criteria

- New user registration creates one profile row.
- Role and permission pivots enforce uniqueness.
- Email uniqueness respects tenant boundaries.
