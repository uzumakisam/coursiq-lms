# Coursiq Laravel Auth+RBAC Implementation Pack

This directory contains the first executable implementation slice from the Auth+RBAC spec pack.

## Included

- API routes for auth, profile, sessions, and RBAC admin endpoints (`routes/api.php`)
- Domain models (`User`, `Profile`, `Role`, `Permission`, `UserSecuritySetting`, `SocialAccount`, `LoginAttempt`)
- Auth actions (`RegisterUserAction`, `LoginUserAction`, `LogoutUserAction`, `EnableTwoFactorAction`, `DisableTwoFactorAction`)
- RBAC actions (`AssignRoleToUserAction`, `SyncRolePermissionsAction`)
- HTTP controllers (Auth, Profile, Session, TwoFactor, AdminRole)
- Request validation objects for all key auth/profile payloads
- Middleware (`EnsureUserIsActive`)
- Event + listener profile bootstrap (`UserRegistered`, `CreateProfileForRegisteredUser`)
- Service providers (`AuthModuleServiceProvider`, `AccessControlServiceProvider`, `AuthServiceProvider` gate bootstrap)
- Migrations and seeder for profile + RBAC schema baseline

## Migration Order

Files are prefixed in ascending order to match the implementation sequence.

## Next Step

Integrate this pack into a real Laravel 12 app (`app/`, `bootstrap/app.php`, middleware aliases, provider registration, sanctum setup, tests) and then implement the remaining PRD modules by roadmap phase.
