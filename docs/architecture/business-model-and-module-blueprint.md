# Business Model and Product Module Blueprint

Status: Corrected product baseline
Branch: `monolit`

## 1. Product positioning

The product is a multi-organization **Learning Management System (LMS) delivered as B2B SaaS**. It is not a course marketplace.

The platform sells access to LMS software and its configurable capabilities. Organizations subscribe to use the platform and operate their own learning environment. Courses are learning content and academic resources inside an organization, not products offered for sale.

All platform users are consumers of the LMS service. Their roles (owner, administrator, teacher, student, parent/guardian) define permissions and learning responsibilities; none of these roles is a seller role.

## 2. Customer and actor model

| Actor | Purpose | Scope |
| --- | --- | --- |
| Platform operator / SUPERADMIN | Operates the SaaS platform, plan catalog, global controls, and platform billing | Global |
| Organization owner | Owns the organization relationship and manages its LMS subscription | Organization |
| Organization admin | Manages organization operations within delegated permissions | Organization |
| Teacher | Creates and delivers learning activities for assigned classes/courses | Assigned learning resources |
| Student | Consumes learning content and participates in learning activities | Own enrollment and permitted resources |
| Parent / guardian | Follows linked students' learning and attendance | Explicit guardian relationships |
| Social account user | Uses independent account-level social features | Account-wide |

A user has one canonical account and may belong to multiple organizations. Membership and role are independent per organization. Social identity and friendships do not require an active LMS organization.

## 3. Revenue model

### 3.1 Organization subscription (the platform's commercial product)

- Every organization starts with the permanent Free plan.
- Free is zero-cost and has no expiry.
- Paid plans are configurable by the platform operator: IDR price, billing interval, feature flags, and quota limits.
- Organization-specific feature and quota overrides may adjust effective entitlements.
- Unlimited is a configurable paid-plan option whose supported quota values may be null (unlimited), subject to platform technical ceilings.
- Paid access is prepaid and manually renewed in the current implementation. Automatic recurring charging is not implemented.
- Expiry, scheduled plan changes, and Free fallback are resolved on demand.
- Platform subscription payments are received by the platform through its Midtrans merchant account or configured platform bank accounts.

### 3.2 Course and learning content

- Courses, lessons, classes, assignments, assessments, attendance, discussions, reviews, bookmarks, progress, and certificates are part of the organization's learning environment.
- Course creation and publication are academic/learning workflows, not commercial listings.
- Enrollment is granted through the organization's learning rules and authorized enrollment workflows, not payment.
- Course pricing, course checkout, course purchase orders, seller/beneficiary identity, course payment proof, commission, settlement, wallet, and payout are outside the LMS product scope.
- Legacy course price columns and historical course-payment records, if present, are compatibility/history data only. They must not create a checkout path, affect enrollment eligibility, or appear as commercial course attributes in Web/API responses.
- A future marketplace would be a separate product/module and a separately approved business decision. It is not part of this LMS.

### 3.3 Social

Social is an independent account-level module. Its current MVP covers discovery, friendship requests, friendships, blocking, and privacy settings. It does not depend on LMS subscriptions or academic records.

## 4. Plan and entitlement rules

Effective organization entitlements resolve from:
1. Organization-specific override, when present.
2. Otherwise the current subscription plan.
3. A missing or null quota means unlimited for that quota key, subject to platform technical ceilings.

Current hard-enforced quota dimensions include active members, courses, storage, attachment size/count, owned-video size/count, and media-file count. Feature flags cover assessments, attendance, announcements, video streaming, certificates, and reports. Do not advertise an entitlement as enforced unless the corresponding write/read path enforces it.

Platform upload ceilings remain independent of plan quotas: attachments are capped at 10 MB and owned videos at 1 GB. Plan limits may be lower, not higher.

## 5. Billing lifecycle

Billing owns only platform SaaS commercial records:
- Subscription plans and organization subscriptions.
- Subscription orders, order items, invoices, payments, and payment events.
- Midtrans integration and platform manual bank-transfer review.
- Entitlement resolution, overrides, and quota definitions.
- Platform billing administration and reconciliation.

Core invariants:
- Pending subscription orders never grant paid access.
- Payment fulfillment is idempotent and based on trusted gateway verification or authorized platform manual approval.
- Checkout snapshots plan and billing interval details.
- Duplicate/out-of-order gateway notifications must not grant duplicate entitlements.
- Late gateway payments are routed to review/reconciliation.
- Eligible organization owners/admins can access billing screens when LMS subscription access expires.
- Billing must reject order types outside organization subscription.

### No-refund policy

The application does not provide a customer refund request or operator refund workflow. Cancellation stops the next renewal; paid access remains until the end of the current paid period. No prorated refund is provided by the application. Provider-originated reversals and chargebacks remain external reconciliation records, subject to mandatory law and provider requirements.

## 6. Module responsibility map

### CORE
Canonical user identity, authentication/session lifecycle, organizations, memberships, organization context, provisioning, and shared account infrastructure.

### ACL
GLOBAL and ORGANIZATION roles/permissions, assignments, evaluation, and middleware/policy integration.

### BILLING
SaaS plans, organization subscriptions, subscription orders, invoices, payments, gateway integration, platform payment review, entitlements, and quota resolution. Billing has no course-purchase or seller/settlement domain.

### LMS
Academic structure, courses, lessons, classes, enrollments, progress, assessments, assignments, attendance, announcements, learning discussions/reviews/bookmarks, certificates, reports, and learning workflows. LMS consumes Billing entitlements but does not create payment orders for courses.

### SOCIAL
Independent account-level discovery, friend lifecycle, blocks, and privacy settings.

## 7. MVP scope

### Included
- Multi-organization accounts and scoped memberships.
- Global and organization ACL.
- Organization LMS and academic workflows.
- Course catalog for learning discovery inside an organization.
- Enrollment through organization learning workflows.
- Free, paid, and configurable Unlimited SaaS plans.
- Midtrans and manual bank transfer for organization subscriptions.
- Social Web MVP as an independent module.

### Excluded
- Course marketplace or public seller listings.
- Paid course checkout or course-specific payment.
- Organization seller profiles, KYC/seller verification, and beneficiary bank accounts.
- Course commissions, revenue sharing, settlement, escrow, wallet, and payout.
- Automatic recurring subscription charging.
- Customer-facing refund workflow.
- Social feed, posts, comments, messaging, and creator monetization.

## 8. Commercial decisions still required

1. Final SaaS plan names, prices, billing intervals, and feature matrix.
2. Exact quota values for each plan.
3. Failed-payment, retry, grace, late-payment, and support policy.
4. Tax/invoice numbering, buyer identity, legal retention, and platform legal entity requirements.
5. Data export/deletion policy when an organization leaves or remains on Free.
6. Support/SLA commitments per plan.
7. Terms, privacy notice, cancellation disclosure, and no-refund wording.

## 9. Acceptance principles

A capability is ready only when its owning module, domain rules, authorization, tenant boundaries, lifecycle transitions, Web/API behavior, UI, documentation, and operational policy agree. Deferred capabilities must not be represented as implemented.
