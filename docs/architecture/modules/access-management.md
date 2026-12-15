# Daijo MES: Access Management & RBAC Suite

## Overview
Enterprise role-based access control (RBAC), permission matrix, and plant access middleware (`/access-management`).

**Routes & Components**:
- Canonical route: `GET /access-management` (`admin.access-management`)
- Legacy alias: `GET /user-role-manager` (`admin.user-role-manager`)
- Manager Components: `UserRoleManager`, `RoleManager`, `PermissionManager`

---

## Four-Pillar Architecture
1. **Users (`tab=users`, `UserRoleManager`)**: User account credentials, plant/branch scope assignment, password reset, active/deleted status.
2. **Roles (`tab=roles`, `RoleManager`)**: System and custom roles directory, user associations, and role permission configuration via dedicated modals.
3. **Permissions (`tab=permissions`, `PermissionManager`)**:
   - **Immutable Identifier (`name`)**: `permissions.name` (e.g. `second-process-reports`) is strictly read-only (application gates depend on it).
   - **No Create / Delete via UI**: Permissions cannot be added or deleted by administrators via web interface.
   - **Editable Attributes**: Administrators can only edit human-readable `label`, `group` (module grouping), and `description`.
4. **Permission Matrix (`tab=matrix`, `RoleManager`)**:
   - **Strictly Read-Only Reference Plane**: The 2D permission matrix is purely an audit and inspection reference grid.
   - **Zero Direct Mutation**: Never place `wire:click` toggle buttons or batch actions directly inside the 2D matrix table cells to prevent accidental flips.
   - **Deliberate Role Configuration**: Permission changes must be executed from the `Roles` directory via the role permission configuration modal (`manage-permissions-modal`) requiring an explicit commit.

---

## Database Architecture & Evaluation
- `permissions`: `[id, name, label, group, description]`
- `roles`: `[id, name, permissions_configured]`
- `role_permissions`: pivot `[role_id, permission_id]`
- `roles.permissions_configured`: boolean flag distinguishing configured roles from legacy fixtures.
- Dynamic evaluation in `AuthServiceProvider` and `User::hasPermission()`. `SUPER-ADMIN` retains root access via `Gate::before`.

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

