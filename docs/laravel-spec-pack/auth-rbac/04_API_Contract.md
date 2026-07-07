# 04 — API Contract (Auth + RBAC)

Base path: `/api/v1`

## 1) Auth Endpoints

## POST `/auth/register`

Request:

```json
{
  "first_name": "Asha",
  "last_name": "Roy",
  "email": "asha@example.com",
  "password": "StrongPass!123",
  "password_confirmation": "StrongPass!123",
  "terms_accepted": true
}
```

Validation:

- first_name/last_name required, max 100
- email required, email format, unique in tenant scope
- password min 10, mixed complexity
- terms_accepted must be true

Response 201:

```json
{
  "success": true,
  "message": "Registration successful. Verify your email.",
  "data": {
    "user_id": 121,
    "email_verification_required": true
  }
}
```

## POST `/auth/login`

Request:

```json
{
  "email": "asha@example.com",
  "password": "StrongPass!123",
  "remember": true,
  "recaptcha_token": "optional"
}
```

Response 200:

```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "access_token": "token",
    "token_type": "Bearer",
    "expires_in": 3600,
    "requires_2fa": false,
    "user": {
      "id": 121,
      "email": "asha@example.com",
      "roles": ["instructor"]
    }
  }
}
```

Errors:

- 401 invalid credentials
- 423 account locked/suspended

## POST `/auth/logout`

- Auth required
- Revokes current token/session

## POST `/auth/forgot-password`

Request: `{ "email": "..." }`

Response: generic success message (never leak account existence)

## POST `/auth/reset-password`

Request:

```json
{
  "token": "reset-token",
  "email": "asha@example.com",
  "password": "NewStrongPass!123",
  "password_confirmation": "NewStrongPass!123"
}
```

## POST `/auth/2fa/enable`

- Returns secret and QR payload for enrollment.

## POST `/auth/2fa/verify`

- Request: OTP code
- Enables 2FA on successful verification

## POST `/auth/2fa/disable`

- Requires current password or elevated auth confirmation

## GET `/me`

- Returns user + profile + role summary + security flags

## 2) Profile Endpoints

## GET `/me/profile`

Response includes:

- username
- display_name
- avatar_url
- bio
- preferences

## PUT `/me/profile`

Request:

```json
{
  "display_name": "Asha Roy",
  "bio": "Instructor in data science",
  "website_url": "https://example.com",
  "preferences": {
    "locale": "en",
    "timezone": "Asia/Kolkata"
  }
}
```

Validation:

- display_name max 120
- bio max 2000
- website URL format if present

## 3) Session Endpoints

- `GET /me/sessions`
- `DELETE /me/sessions/{sessionId}`
- `DELETE /me/sessions` (revoke all except current)

## 4) Admin RBAC Endpoints

All require admin permissions.

- `GET /admin/roles`
- `POST /admin/roles`
- `PUT /admin/roles/{id}`
- `DELETE /admin/roles/{id}`
- `GET /admin/permissions`
- `PUT /admin/roles/{id}/permissions`
- `PUT /admin/users/{id}/roles`

## Role Create Request

```json
{
  "name": "Content Manager",
  "slug": "content_manager",
  "description": "Can moderate and publish content"
}
```

## Sync Role Permissions Request

```json
{
  "permissions": [
    "courses.view",
    "courses.publish",
    "reviews.moderate"
  ]
}
```

## 5) Authentication & Authorization Rules

- Public: register, login, forgot/reset password, social callbacks.
- Authenticated: me/profile/sessions/logout.
- Permission-guarded: role and permission management endpoints.

## 6) Rate Limiting

- login: 5 attempts/minute per IP/email bucket
- forgot/reset: 3 requests/15 minutes per account/IP
- 2FA verify: 5 attempts/10 minutes

## 7) API Acceptance Criteria

- Contracts implemented exactly with validation and status codes.
- Profile auto-created at register and retrievable immediately.
- RBAC endpoints deny unauthorized users with 403.
