# 05 — UI Screens & UX Flows (Auth + RBAC)

## 1) Design Goals

- Fast onboarding
- Clear security cues
- Zero ambiguity on role/permission management
- Responsive and accessible forms

## 2) Public Auth Screens

## Login Screen

Purpose:

- secure sign-in for all user types.

Components:

- Email field
- Password field with show/hide toggle
- Remember me checkbox
- Login button
- Social login buttons
- Forgot password link

States:

- Loading button spinner
- Invalid credentials inline alert
- Account suspended banner

Accessibility:

- Labels bound to inputs
- Keyboard tab order
- ARIA live region for errors

## Register Screen

Components:

- first/last name
- email
- password + strength meter
- terms checkbox
- create account button

Success state:

- “Check your email to verify account.”

## Forgot Password Screen

- Email input
- Submit button
- Generic confirmation message

## Reset Password Screen

- New password
- Confirm password
- Submit

## 2FA Challenge Screen

- OTP input (6 digits)
- Backup code alternative
- Retry/error helper text

## 3) Authenticated User Screens

## Profile Settings

Sections:

- Profile info (display name, bio, website)
- Avatar upload
- Preferences (locale/timezone)

## Security Settings

- Enable/disable 2FA
- View/download backup codes
- Active sessions list with revoke actions
- Change password form

## 4) Admin RBAC Screens

## Role List

Components:

- Search by role name/slug
- Create role button
- Table: role, users count, system flag, actions

## Role Editor

- Name/slug/description form
- Permission checklist grouped by module
- “Select all in module” toggle
- Save button

Validation:

- slug unique per tenant
- at least one permission for operational roles

## User Role Assignment

- User table with filter by status/role
- Assign roles modal with multi-select
- Confirmation dialog before overwrite/sync

## 5) Responsive Behavior

- Desktop: table-first views for admin management
- Mobile: card lists with expandable details and sticky action buttons

## 6) Error & Empty States

Empty:

- No roles created yet
- No active sessions found

Error:

- API failure toast + inline retry button

## 7) UX Acceptance Criteria

- All auth flows complete without page crashes.
- Form validation errors are field-level and human-readable.
- RBAC actions require explicit confirmation for destructive changes.
