# Modular ACL Security & Code Audit

Audit date: 2026-12-19  
Branch: `monolit`  
Repository: `ukik/laravel-lms`  
Scope: ACL module, Core organization context, Web/API route registration, role assignment, seeders, and ACL schema.

## Executive result

The reviewed implementation has a sound Global/Organization ACL foundation. No confirmed direct privilege-escalation path was found in the reviewed permission evaluators, middleware, and role-assignment flows.

Two issues were identified and remediated during this audit:

1. Global role-name uniqueness depended on application validation. The existing composite unique index includes nullable `organization_id`; MySQL permits multiple NULL values, so concurrent writes could create duplicate GLOBAL role names. A dedicated nullable `global_name` key and unique index now enforce uniqueness at database level. The ACL Role model maintains this key automatically and hides it from serialized output.
2. Organization Web ACL routes were nested inside `subscription.web.access`, while Organization ACL API routes were already independent of LMS subscription middleware. Web ACL is now mounted inside authenticated active-organization context but outside LMS subscription access, matching the API boundary.

## Verified controls

### Scope and permission evaluation

- Global permission evaluation accepts only registered GLOBAL permission keys.
- SUPERADMIN override is limited to registered GLOBAL permissions; it does not grant organization permissions.
- Organization permission evaluation requires an ACTIVE membership, a canonical membership `role_id`, ORGANIZATION role scope, and matching organization ID.
- API and Web organization permission middleware delegate to the same permission evaluator.
- Active API organization context is resolved from the authenticated user's ACTIVE membership, not trusted directly from the request header.
- Web active organization context is resolved from the authenticated user's ACTIVE membership in session context.

### Role administration

- Global role assignment and revocation use `GlobalRoleAssignmentService`.
- Organization role assignment uses `OrganizationRoleAssignmentService` to validate scope, organization ownership, and permission containment.
- Delegated managers cannot grant permissions they do not themselves hold.
- Global system roles are protected from delegated assignment/revocation and role editing/deletion.
- Organization OWNER identity is resolved through canonical role ID and scope, not legacy pivot role text.
- Ordinary member-management routes cannot assign, demote, or remove OWNER.
- ADMIN assignment is restricted to OWNER.
- Permission catalogs are code/seeder-managed; user-facing role management cannot create permission keys.
- Organization system-role seeding reconciles built-in permissions using `sync()`; custom roles are not overwritten.

### Route boundaries

- Global ACL Web routes are under authenticated session middleware and global permission middleware.
- Global ACL API routes are under Sanctum and global permission middleware.
- Organization ACL API routes are under Sanctum and active organization context, outside LMS subscription middleware.
- Organization ACL Web routes are under authenticated active organization context, outside LMS subscription middleware.
- LMS routes retain their own subscription and feature middleware.
- Social account-level routes remain separate from organization ACL and LMS subscription context.

## Remediations applied

### 1. Database-enforced GLOBAL role-name uniqueness

Added migration `2026_12_19_000047_enforce_global_role_name_uniqueness.php`:

- Adds nullable `roles.global_name`.
- Backfills it from `roles.name` for GLOBAL roles.
- Adds a unique index on `global_name`.
- Organization roles keep NULL in this column, so organization role names remain scoped to their organization.

The ACL Role model automatically sets `global_name` for GLOBAL roles and clears it for ORGANIZATION roles. The internal key is hidden from serialized model output.

### 2. Web/API subscription boundary consistency

Moved `require __DIR__.'/web_acl.php'` out of the `subscription.web.access` group while retaining the enclosing `active.web.organization` and authentication context. Organization ACL management therefore remains available for membership and access administration even if an LMS subscription expires.

## Remaining verification / limitations

- The latest pre-remediation GitHub Actions run on commit `330fcbf34770d4ae11cf3727387f0a2bba713eda` passed Composer manifest validation, dependency installation, PHP syntax checks, Laravel route registration, Blade compilation, and database migrations.
- Post-remediation GitHub Actions run #803 on commit `62e988a508307681db454473ddf61c9826c8c53a` passed PHP syntax, route registration, Blade compilation, and database migrations, including the new global-role unique index.
- GitHub Actions run #804 for the Web ACL route-boundary change also completed successfully, including PHP syntax, route registration, Blade compilation, and database migrations.
- Unit tests and end-to-end authorization tests were not run; unit testing remains paused by project decision.
- Production database engine and existing production data were not directly inspected. Before deploying the new migration, confirm there are no pre-existing duplicate GLOBAL role names; the unique index will intentionally reject such duplicates.
- This is a repository code audit, not a penetration test. Runtime negative-path checks should still cover cross-organization role IDs, inactive memberships, delegated privilege escalation, SUPERADMIN scope boundaries, and OWNER protection.

## Final assessment

**Architecture:** sound and modular.  
**Reviewed code paths:** no confirmed critical authorization bypass found.  
**Audit remediations:** applied on `monolit`.  
**Release status:** do not declare production-ready until the post-change CI smoke run succeeds and the remaining authorization negative-path checks are completed.

Do not merge this branch into `main` as part of this audit.
