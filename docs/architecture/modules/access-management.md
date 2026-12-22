# Daijo MES: Access Management & RBAC Suite

## Overview
Enterprise role-based access control (RBAC), permission matrix, and plant access middleware (`/access-management`).

**Routes & Components**:
- Canonical route: `GET /access-management` (`admin.access-management`)
- Legacy alias: `GET /user-role-manager` (`admin.user-role-manager`)
- Manager Components: `UserRoleManager`, `RoleManager`, `PermissionManager`

---

## Architecture Overview
- **Users (`tab=users`, `UserRoleManager`)**: User account credentials, plant/branch scope, **Role (signing/identity)**, **Permission Group (access/CRUD)**, `is_superuser` flag, password reset, active/deleted status.
- **Roles (`tab=roles`, `RoleManager`)**: Organizational/signing role directory (`users.role_id`). Used by `User::canSign()`, `hasRole()`, and `hasRoleAccess()` against `config/roles.php` `signature_mapping`.
- **Permission Groups (`tab=groups`, `PermissionGroupManager`)**: Reusable permission bundles (`permission_groups` + `permission_group_permissions`, assigned via `users.permission_group_id`). Controls what a user can access, view, and CRUD (`User::hasPermission()`, Gates, Policies, Navigation).
- **Permissions (`tab=permissions`, `PermissionManager`)**:
  - **Immutable Identifier (`name`)**: `permissions.name` is strictly read-only (application gates depend on it).
  - **Editable Attributes**: Administrators can edit `label`, `group`, and `description`.
- **Permission Matrix (`tab=matrix`, `PermissionGroupManager`)**:
  - **Strictly Read-Only Reference Plane**: 2D grid of `PermissionGroup × Permission`.

---

## Database Architecture & Evaluation
- `permissions`: `[id, name, label, group, description]`
- `permission_groups`: `[id, name, description, is_active]`
- `permission_group_permissions`: pivot `[permission_group_id, permission_id]`
- `roles`: `[id, name]`
- `users.is_superuser`: boolean flag for global root bypass in `Gate::before`, `User::hasPermission()`, and `User::canSign()`.
- `users.allow_auto_login`: boolean flag (default `false`) controlling `/auto-login/{user_id}`. Only `isSuperuser()` users may toggle it via `UserRoleManager::toggleAutoLogin()`, and superuser target accounts are always blocked from auto-login even if the flag is set. Successful auto-login attempts are audited via `activity('auth')` and `Log::info`; denied attempts redirect to `/login` with a generic error message to prevent account enumeration.

---

## Second Process Permissions (Per-Ability Policy Gating)
- Policy-backed Second Process modules use per-ability permissions matching their Policy methods:
  - `second-process-work-orders.*`: `.view`, `.create`, `.update`, `.release`, `.revert`, `.delete`
  - `second-process-reports.*`: `.view`, `.create`, `.update`, `.delete`, `.sign`, `.reject`
  - `second-process-first-piece.*`: `.view`, `.create`, `.update`, `.delete`, `.sign`
  - `second-process-ipqc.*`: `.view`, `.create`, `.update`, `.delete`
- Single-purpose Second Process modules:
  - `second-process-dashboard`: Floor Overview Dashboard & Live Machine Monitor.
  - `second-process-sessions`: Production Sessions / Line Gateway execution.
  - `second-process-approvals`: Production Approvals authorization.
  - `second-process-analytics`: Daily Report Analytics dashboard.
  - `second-process-defects`: Defect Catalog & Aliases management.
- **Plant Access Middleware (`EnsureSecondProcessPlantAccess`)**: Unauthorized web requests redirect back to the previous page with error flash message, API requests return 403 JSON.

