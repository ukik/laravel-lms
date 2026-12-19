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

## Follow-up LMS tenant-isolation review

Date: 2026-12-19  
Branch: `monolit`

### Assessment answer-key exposure

**Severity: Medium — assessment confidentiality**

The API assessment question listing endpoint was protected by `assessment.view` and the assessment view policy, but returned complete question models. This included `correct_answer` and `explanation`. A read-only role with assessment view permission could therefore retrieve answer keys even without assessment management permission.

**Remediation applied**

- The API question listing now returns only learner-safe fields for users without `assessment.manage`.
- Users with the explicit `assessment.manage` permission retain the full question payload for authoring and review.
- The Web question view was also inspected: answer keys are only rendered in management controls, which are conditional on management permission.

### Tenant isolation paths reviewed

- Course and lesson lookups are constrained through the active organization or the organization-owned course relation.
- Assignment and assessment operations resolve the parent course within the active organization before resolving child resources.
- Learner submission and assessment attempt reads are constrained by active organization and authenticated user.
- Parent learning and attendance views require an active guardian link in the active organization.
- Attachment download and deletion first resolve the attachment within the active organization and then enforce learner ownership, enrollment, or course-manager access.
- Discussion, review, bookmark, and reaction workflows constrain content through active organization, course enrollment, teacher assignment, or the user's own records.

No additional confirmed cross-organization IDOR was identified in the reviewed paths. This is a static review, not proof that every route and resource is free of IDOR.

### Remaining LMS verification

- Execute negative-path tests with two organizations and deliberately exchanged resource IDs.
- Verify custom read-only roles cannot access answer keys or grade learner work.
- Verify teacher assignment changes revoke access to previously assigned courses and attachments.
- Run the full automated test suite when testing is resumed.

## LMS billing and payment authorization follow-up

Date: 2026-12-19  
Branch: `monolit`

### Legacy organization-role checks in API billing and paid-course fulfillment

**Severity: High — authorization consistency**

The API billing checkout and subscription-cancellation actions checked the legacy `organization_user.role` text field. The paid-course fulfillment service also used that field to decide whether the purchaser remained an active STUDENT.

This bypassed the canonical ACL role identity, which is the membership's `role_id` resolved against a role in the same organization with `scope = ORGANIZATION`. A stale or inconsistent legacy role string could therefore produce a different authorization decision from Web and the ACL permission evaluator.

**Remediation applied**

- API subscription checkout and cancellation now use `User::hasOrganizationRole()` for OWNER/ADMIN checks.
- API course checkout now uses `User::hasOrganizationRole()` for the STUDENT check.
- Course purchase fulfillment now re-resolves the purchaser's active STUDENT role through the same canonical role helper before granting enrollment.
- Web billing already used the canonical role helper for these checks; no Web authorization rewrite was needed.

### Payment flow review

The inspected payment paths include order ownership and active-organization checks, manual proof ownership, organization-scoped manual review, SUPERADMIN-only platform reconciliation, verified Midtrans notifications, amount/currency matching, and shared paid/refund fulfillment services.

No additional confirmed payment authorization bypass was found in the inspected paths. The payment lifecycle still needs operational negative-path tests, including duplicate/out-of-order webhook delivery, late payment reconciliation, refund confirmation, and failure recovery after an order is marked PAID but downstream fulfillment fails.

### Verification and remaining limitations

- The two legacy-role checks were replaced directly on `monolit`.
- Laravel Runtime Smoke Checks should validate PHP syntax, route registration, Blade compilation, and migrations after these commits.
- No unit tests, integration tests, live Midtrans calls, or production database checks were performed.
- This remains a static security review; do not treat the billing/payment workflow as production-certified until the listed negative-path and gateway tests are completed.

### Additional legacy-role checks in course learning and school roster

**Severity: High — role identity consistency**

A targeted scan of the LMS API controllers found two further authorization/validation paths that still trusted the legacy `organization_user.role` text:

- Free-course enrollment checked the legacy STUDENT label instead of the canonical organization role.
- School roster validation used the legacy role label to validate TEACHER, STUDENT, and PARENT membership references.

**Remediation applied**

- Free-course enrollment now calls `User::hasOrganizationRole()`.
- Roster validation now resolves the expected role through `role_id`, constrained to the same organization and `scope = ORGANIZATION`, while preserving the existing active-membership and update behavior.
- A follow-up scan of the first set of LMS API controllers found no additional direct legacy role-text checks in those inspected files. This is not a claim that every LMS file has been exhaustively scanned.

### Web school-roster role lookup consistency

The Web school-roster page also used the legacy membership role text for teacher, student, and parent dropdowns and for roster validation. These were aligned with the API implementation: dropdown queries and validation now resolve organization-scoped role IDs. This keeps Web and API roster behavior consistent with canonical ACL role assignments.



## Core and ACL integration follow-up

Date: 2026-12-20  
Branch: `monolit`

### Organization status was not independently enforced by authorization helpers

**Severity: Medium — defense-in-depth tenant authorization**

The API and Web active-organization middleware already rejected inactive organizations. However, `User::hasOrganizationRole()` and `OrganizationPermissionService::allows()` previously checked active membership and canonical organization-scoped role identity without independently requiring the organization itself to remain ACTIVE. Calls made outside the active-organization middleware could therefore return a positive role/permission result for a membership in an inactive organization.

**Remediation applied**

- The canonical role helper now requires `organizations.status = ACTIVE` in addition to active membership and matching organization-scoped role ID.
- The ACL permission evaluator applies the same active-organization condition before resolving the permission.
- Soft-deleted organizations remain excluded by the Eloquent organization relationship's normal soft-delete scope.

### Billing permission catalog wording

The organization permission catalog still described `billing.manage` as allowing subscription and course-purchase orders. The description now reflects the corrected SaaS model: managing organization subscription orders only. The permission key and assignments are unchanged.

### Operational and structural follow-ups

- Organization archival currently soft-deletes the organization and makes it unavailable through normal active-organization context. Subscription/history records are retained. A formal restore, retention, and subscription-state policy should be decided before adding lifecycle automation.
- There is no dedicated organization-owner transfer workflow. This is an operational feature gap for ownership succession and should be designed with explicit re-authentication and audit requirements before implementation.
- Built-in organization role definitions are duplicated between provisioning and the organization ACL seeder. They currently match, but a future focused change should move the definitions into one ACL-owned catalog to prevent drift.
- Shared `App\\Models\\User` and `App\\Models\\Organization` still expose relationships to multiple modules. This is documented migration debt; avoid broad model namespace changes during security hardening.

### Verification limitations

This follow-up was reviewed statically. The changes were not validated with unit tests, authorization-negative tests, production database checks, or browser tests. The Laravel Runtime Smoke Checks workflow is the available CI verification, not proof of full tenant-security correctness.


### Organization-scoped notifications were hidden on the account-level route

The notification routes are registered in the authenticated Core group and intentionally do not require active-organization middleware, so they can also display Social/account-level notifications. The controller previously relied only on the `activeOrganization` request attribute, which is not populated on those routes. Consequently, organization-scoped learning notifications could be filtered out on the normal notification page.

**Remediation applied**

- Notification filtering now uses the active-organization request attribute when present.
- On the account-level route, it resolves the selected organization ID from the Web session and validates that the organization is ACTIVE and the user still has ACTIVE membership.
- If there is no valid selected organization, only account-wide notifications are shown.
- The notification routes remain independent from LMS subscription middleware, preserving account-level Social notifications.



## Organization lifecycle and Billing integration follow-up

Date: 2026-12-20  
Branch: `monolit`

### Archival and ownership lifecycle

- The current Web organization destroy action performs Eloquent soft deletion. Normal organization relations and active-organization middleware then exclude the archived record.
- Organization membership, subscription, orders, invoices, and learning records are retained; no destructive cascade is executed by the soft-delete operation.
- There is no restore endpoint or explicit retention/purge policy. Re-activation and restoration must not be inferred from the current archive action.
- There is no owner-transfer workflow. The existing OWNER protection prevents ordinary member assignment/removal but does not provide succession or recovery if the owner loses access.
- Do not implement automatic subscription cancellation, suspension, or deletion as a side effect of soft deletion until the product policy defines whether archived organizations retain paid access, can be restored, and how billing periods are handled.

### Provisioning and ACL boundary

Provisioning currently creates OWNER, ADMIN, TEACHER, STUDENT, and PARENT roles directly in Core. The organization ACL seeder separately owns the built-in role/permission catalog. The definitions were compared and currently align, but their duplication creates drift risk. A focused follow-up should make ACL the single owner of role definitions and expose a provisioning operation/event to Core; do not move all provisioning logic into ACL.

### Billing integration issue found and fixed

The API invoice listing previously scoped invoices by organization and requesting user but did not restrict the related order type. Web invoice history already restricted results to `ORGANIZATION_SUBSCRIPTION`. The API query now applies the same order-type restriction, preventing legacy non-subscription invoices from appearing in the LMS subscription billing history.

### Remaining policy decisions

1. Define organization states and transitions separately from soft-delete/archive state.
2. Decide who may archive, restore, or request ownership transfer, and require re-authentication for sensitive ownership changes.
3. Define subscription behavior while archived, including paid-period preservation and restoration.
4. Define retention and eventual purge separately; never hard-delete organization data as part of routine archival.

