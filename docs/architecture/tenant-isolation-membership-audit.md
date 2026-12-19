# Tenant Isolation & Membership Lifecycle Audit

Date: 2026-12-20  
Branch: `monolit`  
Reviewed HEAD: `63bdd5e34337f96397cd64423bf293fdad623636`

## Scope

Static repository review of:

- Core organization context and membership endpoints.
- Organization ACL member and role endpoints on Web and API.
- Canonical organization permission evaluation.
- Representative LMS tenant-owned resources: courses, lessons, attachments, video assets, parent-linked learning records, attendance, and reports.
- Route composition and middleware placement for organization-scoped Web and API endpoints.

This is a targeted static audit. It is not an exhaustive review of every LMS controller, a penetration test, or a substitute for two-tenant negative-path tests.

## Executive result

**No confirmed cross-organization IDOR was found in the inspected paths.** The active organization context is resolved from the authenticated user's ACTIVE membership and an ACTIVE organization. The representative LMS resource lookups then constrain parent records to that active organization before resolving child records.

No broad code rewrite was justified by the inspected evidence. The remaining work is primarily targeted concurrency hardening and automated negative-path verification.

## Findings

### 1. Active organization context

**Status: PASS in inspected middleware**

- API requires the `X-Organization-Id` header, then resolves the organization through the authenticated user's organization relationship.
- Web resolves the selected organization from the session through the same user relationship.
- Both paths require `organizations.status = ACTIVE` and membership pivot `status = ACTIVE`.
- Web falls back to another active membership or redirects when no valid organization is available.
- ACL permission evaluation independently checks active organization, active membership, and the canonical organization-scoped role ID.

Changing the organization ID in a request header or session therefore does not by itself grant access to another tenant.

### 2. Membership lifecycle and role assignment

**Status: PASS for inspected authorization rules; concurrency hardening remains**

- Member listing is scoped to the active organization and ACTIVE memberships.
- Member creation validates the target role belongs to the active organization and has ORGANIZATION scope.
- Member creation serializes additions by locking the organization and target user, rechecks existing membership, enforces subscription member limits, and prevents ordinary OWNER assignment.
- Role assignment requires an ACTIVE membership and a role belonging to the active organization.
- The ACL assignment service rejects roles containing permissions from another scope and prevents granting permissions the actor does not hold.
- OWNER cannot be assigned or changed through ordinary member-role endpoints.
- Member removal only resolves an ACTIVE member in the active organization and prevents removal of OWNER or self-removal.
- Web and API expose corresponding member and role management routes behind organization permission middleware.

**Hardening note:** role assignment and member deactivation currently perform their final pivot updates without the same explicit transaction/row-lock pattern used by member creation. The ACL evaluator still rejects INACTIVE memberships, so the inspected code does not establish an authorization bypass. A follow-up may serialize these mutations to make concurrent role-change/deactivation/reactivation behavior deterministic. This should be implemented with a consistent lock order and revalidation inside the transaction, not by adding isolated locks to only one transport.

**Product workflow gap:** there is still no dedicated OWNER transfer/recovery workflow. Do not weaken OWNER protection as a workaround.

### 3. Course and lesson tenant boundaries

**Status: PASS in inspected Web/API course controllers**

- Course list, show, update, and delete queries constrain `organization_id` to the active organization.
- Teacher course lists additionally constrain the active teacher assignment.
- Teacher assignment IDs are validated and resolved within the active organization.
- Lesson operations resolve the course within the active organization first, then resolve lessons through that course relationship.
- Cross-organization course IDs therefore fail at the parent lookup before child lesson operations proceed.

### 4. Attachments

**Status: PASS in inspected API paths**

- Lesson attachment upload resolves the course by active organization, then resolves the lesson through that course.
- Submission attachment upload resolves the assignment by active organization, then resolves the submission through that assignment.
- Submission upload additionally requires the authenticated user to own the submission and checks assignment/submission state.
- Attachment download/deletion were previously reviewed as organization-scoped and access-checked; this audit did not repeat every branch of those methods.

### 5. Video streaming

**Status: PASS with bearer-link limitation documented**

- Authenticated stream creation resolves the course and lesson under the active organization.
- Enrollment is checked using organization, course, and user IDs.
- Signed stream delivery rechecks asset organization, published course/lesson state, active organization, active membership, subscription access, feature entitlement, manager permission or enrollment, and file existence.
- Signed URLs are temporary bearer links. Anyone who obtains a valid link may use it until expiry, but the link is constrained to the embedded user identity and revalidated against current membership, enrollment, organization, and subscription state. Treat link disclosure as a credential exposure risk and retain the short expiry.

### 6. Parent-linked student records

**Status: PASS in inspected API controller**

- Parent endpoints require the PARENT organization role.
- A requested student must have an ACTIVE guardian link to the authenticated parent in the active organization.
- Attendance is filtered through sessions belonging to the active organization.
- Course enrollments, assessment attempts, and assignment submissions are filtered by active organization and student ID.

### 7. Reports

**Status: PASS in inspected API controller**

- Organization-wide report endpoints require `report.view` and reject teacher access.
- Course, enrollment, roster, announcement, assessment, and assignment aggregates are filtered by active organization.
- Student detail first verifies the student has an enrollment in the active organization, then filters learning and attendance records by that organization.

## No changes made to application code

The reviewed tenant checks were already present and correctly composed in the inspected paths. The concurrency note is a hardening opportunity rather than a demonstrated exploit, so no speculative controller rewrite was made during this audit.

## Required verification before production

1. Use two organizations with overlapping users and deliberately exchange organization, course, lesson, assignment, submission, attachment, video, attendance, report, and student IDs across tenants.
2. Verify every cross-tenant request fails without returning data or mutating records.
3. Verify inactive membership and archived/inactive organization access is denied on both Web and API.
4. Exercise concurrent member add, role assignment, member deactivation, and reactivation; confirm deterministic membership state and quota enforcement.
5. Verify role permission reduction takes effect immediately for existing members.
6. Verify temporary video links stop working after membership deactivation, course unpublishing, subscription expiry, or entitlement removal.
7. Resume automated unit/integration testing only when the project testing pause is lifted.

## Verification status

- Latest inspected branch head: `63bdd5e34337f96397cd64423bf293fdad623636`.
- GitHub Actions Laravel Runtime Smoke Checks #1184 and #1185 completed successfully for the current branch head.
- Unit tests, localhost checks, browser checks, two-tenant negative-path tests, and production database validation were not run.
- Passing smoke checks do not certify tenant isolation or production readiness.

## Assessment

The inspected Core membership and representative LMS tenant boundaries are structurally sound. The remaining blockers are comprehensive negative-path verification, the documented membership mutation concurrency hardening, and an explicit OWNER transfer/recovery workflow. Do not describe the entire application as fully tenant-isolation certified until those checks are completed.
