# ACL Security Model

Status: Implemented foundation; runtime smoke checks required after changes.
Scope: Global platform authorization and organization authorization.

## 1. Scope boundaries

ACL is an independent authorization module in the Laravel modular monolith. It evaluates access; Core, LMS, and Social retain ownership of their resources and business rules.

Two scopes are supported:

- `GLOBAL`: account/platform permissions assigned through `global_role_user`.
- `ORGANIZATION`: tenant permissions assigned through organization membership `role_id`.

A role and its permissions must belong to the same scope. Organization roles must also belong to the active organization. A global role must have `organization_id = NULL`.

## 2. Global authorization

- `GlobalPermissionService` evaluates only registered GLOBAL permissions.
- SUPERADMIN bypasses assignment checks only for registered GLOBAL permissions; it does not implicitly acquire organization permissions.
- `global.permission` is the shared middleware for Web and API global routes.
- Global role assignment/revocation is centralized in `GlobalRoleAssignmentService`.
- System global roles cannot be assigned or revoked by delegated role managers; those operations require SUPERADMIN.
- A delegated role manager can grant only global permissions that the manager already holds.
- Global role records and permission catalogs are filtered by scope and null organization ID.

Routes:
- Web: `/platform/access`, protected by authenticated session and `platform.role.view`; writes require `platform.role.manage`.
- API: `/api/admin/acl`, protected by Sanctum and the same global permissions.
- Organization ACL API: `/api/organization/*`, protected by Sanctum plus active organization context, but deliberately mounted outside LMS subscription middleware.

## 3. Organization authorization

- `OrganizationPermissionService` requires an ACTIVE membership, a valid `role_id`, a role with ORGANIZATION scope, and matching `organization_id`.
- API and Web middleware call the same evaluator.
- Organization role assignment is centralized in `OrganizationRoleAssignmentService`.
- A role can only be assigned inside its own organization.
- A role containing null-scope or cross-scope permissions is rejected.
- Delegated managers cannot assign a role containing permissions they do not hold.
- OWNER checks resolve the canonical role ID and organization scope rather than trusting the legacy pivot text.
- Organization provisioning explicitly creates roles with ORGANIZATION scope.

## 4. Role administration safeguards

- Permission catalogs are code/seeder-managed, not user-created through the UI.
- Role creation and update validate permission keys against the matching scope.
- Delegated role managers cannot add privileges they do not possess.
- System roles are protected from deletion; the OWNER role is immutable through member assignment.
- Role names are unique within their respective scope/organization validation rules.
- Global role assignments use the shared service, not direct controller pivot writes.
- `PermissionSeeder` owns the permission catalogue and global system roles; `OrganizationAclSeeder` owns organization system roles. Built-in organization role permission sets are reconciled with `sync()` on each run, while custom roles are untouched.

## 5. Module boundaries

### Core
Owns identity, organization records, membership context, and platform infrastructure. Core Web owner-only organization updates now resolve OWNER through the canonical ACL role ID.

### LMS
Owns courses, learning content, enrollments, assessments, reports, and LMS discussion moderation. LMS discussion report/moderation permissions remain organization-scoped and are not Social moderation permissions.

### Social
Owns account-level friendships, blocks, discovery, and privacy. These routes intentionally require authentication but do not require an active LMS organization. Social does not depend on LMS ACL roles.

The global permission keys `social.moderation.view` and `social.moderation.manage` are reserved for a future Social content/report moderation workflow. They must not be used to authorize LMS discussion moderation. The current Social MVP has no reportable feed/post/comment moderation workflow, so these permissions are not yet connected to Social moderation routes.

## 6. Reserved platform permissions

`platform.user.view/manage` and `platform.organization.view/manage` are reserved for a future platform-wide user/organization administration interface. Current Global ACL administration provides global role/permission management and user lookup for role assignment; it does not claim to provide full platform user lifecycle or organization lifecycle management.

Do not expose placeholder endpoints or treat these reserved permissions as implemented functionality until their owning Core administration workflows exist.

## 7. Verification status

The GitHub Actions Laravel Runtime Smoke Checks have previously passed Composer manifest validation, dependency installation, PHP syntax checks, route registration, Blade compilation, and database migrations on an earlier ACL implementation commit.

Subsequent ACL hardening changes must pass a fresh smoke run before merge. Unit tests remain paused by project decision. No end-to-end authorization test has been claimed; runtime verification must include:
- SUPERADMIN can access registered GLOBAL permissions but not organization permissions by global override.
- A global role cannot carry organization permissions and vice versa.
- Inactive organization members receive no organization permission.
- A role from another organization cannot be assigned or evaluated.
- Delegated role managers cannot create, update, or assign privileges they do not hold.
- OWNER cannot be demoted/removed through ordinary member-management endpoints.
- Social routes remain usable without an active organization and are not guarded by LMS organization ACL.
