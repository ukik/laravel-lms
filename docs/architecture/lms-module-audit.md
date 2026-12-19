# LMS Module Security & Lifecycle Audit

Date: 2026-12-19  
Branch: `monolit`  
Repository: `ukik/laravel-lms`

## Scope

Static repository review of LMS API/Web route boundaries and selected controllers/services covering organization context, school roster, courses and lessons, assessments, assignments, attendance, discussions, reviews, bookmarks, reactions, attachments, certificates, billing, payment proof, Midtrans notification, subscription activation, and course-purchase fulfillment.

This is a code review, not a penetration test. No unit tests, integration tests, live gateway requests, or production database checks were performed.

## Findings and remediations

### 1. Assessment answer-key disclosure

**Severity: Medium — assessment confidentiality**

The API question listing endpoint could serialize `correct_answer` and `explanation` to a user who had `assessment.view` without `assessment.manage`.

**Fixed:** API responses now return learner-safe fields to read-only viewers. Full authoring fields are retained only for users with `assessment.manage`. The Web question view was inspected and answer keys are rendered only in management controls.

### 2. Canonical organization role enforcement

**Severity: High — authorization consistency**

Several API/Web LMS paths relied on the legacy membership role text instead of canonical `role_id` resolved to an ORGANIZATION role in the same tenant.

**Fixed:**
- API billing OWNER/ADMIN and STUDENT checks use `User::hasOrganizationRole()`.
- Paid-course fulfillment revalidates the active STUDENT role canonically.
- Free-course enrollment uses canonical STUDENT role resolution.
- API and Web school-roster teacher/student/parent validation and dropdowns resolve role IDs scoped to the active organization.

### 3. Payment and fulfillment atomicity

**Severity: High — paid access consistency**

The previous `PaymentFulfillmentService::markPaid()` committed payment/order/invoice as PAID before activating the purchased subscription or course enrollment in a separate transaction. If downstream activation failed, the order could remain PAID while access was not granted. For manual payments, this also removed the payment from the ordinary review queue and made recovery harder.

**Fixed:**
- Payment/order/invoice PAID transition and the corresponding subscription/course activation now execute inside the same database transaction.
- Activation failure rolls back the PAID transition, leaving the payment retryable.
- Existing idempotent activation guards remain in place for subscription orders and course enrollment.
- Midtrans webhook verification and shared fulfillment continue to use the same service.

### 4. Attendance API CRUD parity

**Severity: Medium — API completeness**

The Web Attendance module supported updating and deleting attendance sessions, while the API exposed create, read, and record marking only.

**Fixed:**
- Added PATCH `/api/organization/attendance/{id}` to update session title/date.
- Added DELETE `/api/organization/attendance/{id}` to delete a session and its records transactionally.
- Both endpoints require `attendance.manage`, resolve the session within the active organization, and apply the same `AttendanceSessionPolicy::manage` used by Web.

### 5. Tenant isolation review

Inspected resource lookups constrain the relevant parent course/session/organization before child access. The reviewed paths include course/lesson, assessment/question/attempt, assignment/submission, school roster, attendance, discussion/reply/report, review, bookmark, reaction, attachment, certificate, and parent-linked learner data.

No additional confirmed cross-organization IDOR was identified in the inspected paths. This does not prove every endpoint is free of IDOR.

## Payment lifecycle controls reviewed

- Orders and payments are scoped to the active organization and payer.
- Manual proof upload validates file type/size, writes audit events, and removes the old proof only after the new record commits.
- Manual review locks payment/order rows, prevents self-review, and scopes organization/platform reviewers.
- Midtrans notifications verify the signature and then retrieve transaction status from Midtrans server-to-server.
- Order amount/currency and merchant details are checked.
- Late payment is flagged for reconciliation rather than automatically granting access.
- Refund requests reserve the payment before network I/O and use a stable refund key; ambiguous outcomes remain in reconciliation.
- Paid/refund state changes use shared fulfillment services.

## Remaining release validation

1. Two-organization swapped-ID tests for every tenant-owned resource family.
2. Verify manual and Midtrans fulfillment rollback/retry behavior with injected activation failures.
3. Duplicate and out-of-order Midtrans notification tests, including late settlement, cancellation, refund confirmation, and chargeback.
4. Verify refund and subscription-period handling against the intended commercial policy.
5. Verify teacher assignment revocation and custom read-only assessment roles.
6. Execute automated tests when the paused testing phase is resumed.

## Assessment

The identified LMS authorization consistency, assessment confidentiality, payment atomicity, and Attendance API completeness issues have been addressed on `monolit`. The module is materially hardened, but is not production-certified until negative-path, gateway, and cross-tenant integration checks are executed.
