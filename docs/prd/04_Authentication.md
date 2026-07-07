# Coursiq LMS — Authentication & RBAC PRD

## 1) Business Goal

Deliver secure, flexible identity and access management that supports self-hosted and SaaS modes, enabling enterprise governance while keeping onboarding friction low.

## 2) User Stories

- As a user, I can register/login securely and verify my identity.
- As an admin, I can enforce 2FA and role-based permissions.
- As an organization owner, I can manage users, roles, and session policies.

## 3) Functional Requirements

1. Email/password auth via Laravel Breeze/Fortify.
2. Email verification required by configurable policy.
3. Social login adapters (Google, GitHub, Facebook; extendable).
4. Optional 2FA (TOTP + backup codes).
5. Role-Based Access Control (RBAC) with fine-grained permissions.
6. Session management (active sessions list, revoke all/revoke one).
7. Password policy (length, complexity, history optional).
8. Login risk controls (rate limiting, lockout windows, CAPTCHA).

## 4) Non-Functional Requirements

- p95 auth endpoint latency < 300ms under standard load.
- Account state transitions fully auditable.
- No privilege escalation through client-side controls.

## 5) Tables and Relationships

- `users`
- `password_reset_tokens`
- `social_accounts` (user_id, provider, provider_user_id, token_encrypted)
- `roles`
- `permissions`
- `user_role`
- `role_permission`
- `user_security_settings` (2FA flags, force_password_change)
- `user_sessions` (session_id, ip, ua, last_activity)
- `login_attempts` (email/ip/fingerprint, status)

## 6) API Endpoints

## Public Auth

- `POST /api/v1/auth/register`
  - Request: first_name, last_name, email, password, password_confirmation, terms_accepted
  - Validation: unique email, strong password, terms accepted
  - Response: user summary + verification required flag

- `POST /api/v1/auth/login`
  - Request: email, password, remember, recaptcha_token(optional)
  - Validation: credentials + status active
  - Response: token/session metadata, 2FA challenge flag

- `POST /api/v1/auth/2fa/challenge`
- `POST /api/v1/auth/2fa/verify`
- `POST /api/v1/auth/password/forgot`
- `POST /api/v1/auth/password/reset`
- `POST /api/v1/auth/email/verify`

## Protected

- `GET /api/v1/me`
- `GET /api/v1/me/sessions`
- `DELETE /api/v1/me/sessions/{sessionId}`
- `POST /api/v1/me/2fa/enable`
- `POST /api/v1/me/2fa/disable`

## Admin RBAC

- `GET /api/v1/admin/roles`
- `POST /api/v1/admin/roles`
- `PUT /api/v1/admin/roles/{id}`
- `DELETE /api/v1/admin/roles/{id}`
- `GET /api/v1/admin/permissions`
- `PUT /api/v1/admin/roles/{id}/permissions`
- `PUT /api/v1/admin/users/{id}/roles`

Auth: Bearer token or session cookie + CSRF for web.

## 7) Permissions Matrix (minimum)

- `users.view`, `users.create`, `users.update`, `users.delete`
- `roles.manage`
- `security.manage`
- `settings.auth.manage`

## 8) UI Screens

## Login

- Purpose: secure sign-in entry.
- Components: email/password, show/hide password, remember, social buttons, CAPTCHA region.
- States: loading, invalid credentials, locked account, unverified account.
- Accessibility: keyboard-first, ARIA alerts for errors.

## Register

- Purpose: user onboarding.
- Components: name, email, password meter, terms checkbox.
- States: duplicate email, weak password, success with verification message.

## Security Settings

- Purpose: user self-service security controls.
- Components: 2FA toggle, backup code regeneration, active sessions table, password update form.

## User Management (Admin)

- Purpose: manage platform users.
- Components: filters (role/status/date), table, role assignment drawer, action menu.

## 9) Success Flow

1. User registers.
2. Verification email sent.
3. User verifies and logs in.
4. If required, 2FA challenge completes.
5. Session created and audit event stored.

## 10) Failure Flow

- Invalid credentials → generic error + throttled retries.
- Suspended user → blocked login + contact support message.
- 2FA failure limit exceeded → temporary lockout.

## 11) Edge Cases

- Social login email collision with existing account.
- Tenant-switching users in SaaS context.
- Email verification links expired/replayed.

## 12) Notifications

- New login from unknown device
- Password changed
- 2FA enabled/disabled
- Role changed by admin

## 13) Acceptance Criteria

- Auth flow supports web + API + mobile token issuance.
- RBAC is enforced server-side in policies/middleware.
- Session revocation reflects immediately.
- Security events visible in audit logs.

## 14) Future Enhancements

- Passwordless magic links
- WebAuthn/Passkeys
- Conditional access policies by IP/location
