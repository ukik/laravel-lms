# Core Module Security & Architecture Audit

Date: 2026-12-19  
Branch: `monolit`

## Scope

Reviewed the Core module's account authentication, User and Organization models, organization provisioning, active-organization middleware, organization lifecycle endpoints, Core route registration, membership integration with ACL, and account notifications.

The review was static and repository-based. It was not a penetration test and did not execute unit tests or full negative-path authorization tests.

## Findings and remediation

### 1. Active organization state was not enforced consistently

**Severity: High — tenant-context integrity**

Both API and Web active-organization middleware verified that the user had an ACTIVE membership, but did not verify that the Organization record itself had `status = ACTIVE`. Consequently, an organization marked inactive could still become the active tenant context while its membership remained active.

The organization listing and detail/switch endpoints also did not consistently exclude inactive organizations.

**Remediation applied**

- API active-organization middleware now requires both ACTIVE organization status and ACTIVE membership.
- Web active-organization middleware now applies the same checks and clears an invalid session selection before selecting another active organization.
- API and Web organization index/detail/switch and owner-management lookups now exclude inactive organizations.

### 2. Organization provisioning and built-in role definitions

**Status: Reviewed — no discrepancy found**

Provisioning creates the organization, scoped system roles, role permissions, and OWNER membership inside one database transaction. The OWNER, ADMIN, TEACHER, STUDENT, and PARENT role permission definitions match the organization ACL seeder. Existing custom roles are not overwritten by the seeder.

### 3. Membership and ACL integration

**Status: Reviewed — no confirmed bypass found in inspected paths**

- Membership reads are scoped to the authenticated user's organization relation or the active organization context.
- Role assignment validates organization scope and organization ownership through the ACL assignment service.
- OWNER identity is resolved from the canonical scoped role ID, not the legacy pivot role string.
- OWNER cannot be assigned through ordinary member creation or removed through the inspected member-removal path.
- Organization ACL routes remain independent of LMS subscription middleware by design.

### 4. Authentication

**Status: Reviewed — no confirmed authentication bypass found in inspected paths**

- API and Web login use Laravel authentication/hash verification.
- Public authentication routes have throttling.
- Password reset responses avoid disclosing whether an account exists.
- Successful password resets revoke the user's Sanctum tokens.
- Web login regenerates the session; logout invalidates the session and regenerates the CSRF token.

## Verification

- Changes were committed directly to `monolit`.
- GitHub Actions Laravel Runtime Smoke Checks were triggered for the remediation commit.
- Smoke checks are not a substitute for authorization-negative tests, integration tests, or production database validation.
- Unit tests remain deferred as previously requested.

## Remaining validation before production

1. Run negative-path checks for inactive organizations, inactive memberships, cross-tenant IDs, and unauthorized organization switching on both Web and API.
2. Verify organization status transitions and archival behavior against the intended operational policy.
3. Confirm production database constraints and existing data consistency.
4. Run the project's full automated test suite when unit/integration testing is resumed.

## Assessment

The reviewed Core organization-context issue has been remediated in both Web and API paths. The Core module is improved, but should not be declared fully production-certified until the remaining negative-path and integration checks are executed.
