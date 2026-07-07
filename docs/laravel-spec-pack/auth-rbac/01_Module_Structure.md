# 01 — Module Structure (Laravel 12)

## 1) Architecture Style

- Modular monolith with clean boundaries.
- Service layer for use-cases.
- Repository pattern where DB abstraction adds value (not forced everywhere).
- Event-driven for side effects.

## 2) Proposed Folder Structure

```text
app/
  Modules/
    Auth/
      Application/
        Actions/
          RegisterUserAction.php
          LoginUserAction.php
          LogoutUserAction.php
          EnableTwoFactorAction.php
          DisableTwoFactorAction.php
        DTOs/
        Services/
      Domain/
        Enums/
          UserStatus.php
        Events/
          UserRegistered.php
          UserLoggedIn.php
          UserLoggedOut.php
          TwoFactorEnabled.php
        Exceptions/
      Infrastructure/
        Repositories/
          UserRepository.php
          ProfileRepository.php
        Providers/
          SocialAuthProviderManager.php
      Http/
        Controllers/
          Api/V1/AuthController.php
          Api/V1/SocialAuthController.php
          Api/V1/SessionController.php
          Api/V1/TwoFactorController.php
        Middleware/
          EnsureEmailVerified.php
          EnsureTwoFactorPassed.php
          EnsureUserIsActive.php
        Requests/
          RegisterRequest.php
          LoginRequest.php
          ForgotPasswordRequest.php
          ResetPasswordRequest.php
      Providers/
        AuthModuleServiceProvider.php

    AccessControl/
      Application/
        Actions/
          AssignRoleToUserAction.php
          SyncRolePermissionsAction.php
      Domain/
        Events/
          RoleAssigned.php
          PermissionsUpdated.php
      Infrastructure/
        Repositories/
          RoleRepository.php
          PermissionRepository.php
      Http/
        Controllers/
          Api/V1/AdminRoleController.php
          Api/V1/AdminPermissionController.php
      Providers/
        AccessControlServiceProvider.php

app/
  Models/
    User.php
    Profile.php
    Role.php
    Permission.php
```

## 3) Core Contracts

## Action Pattern

- Each business use-case implemented as one action class.
- Controller delegates only orchestration and response mapping.

## Service Pattern

- Use services for multi-action workflows (e.g., registration + profile bootstrap + notifications).

## Event Pattern

- Events are emitted inside action/service after successful transaction.

## 4) Dependency Rules

- Controllers depend on Application layer only.
- Application depends on Domain contracts and repository interfaces.
- Infrastructure implements repository interfaces.
- No controller should directly contain business logic.

## 5) Coding Standards

- PSR-12
- Strict typing enabled where practical
- FormRequest validation for all incoming payloads
- API Resource classes for response normalization

## 6) Tenancy Readiness

- Add `tenant_id` nullable columns where relevant.
- Authorization checks must include tenant context in SaaS mode.
