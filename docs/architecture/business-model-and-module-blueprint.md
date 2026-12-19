# Business Model and Product Module Blueprint

Status: Working baseline aligned with current implementation and explicit product decisions
Branch: `monolit`

## 1. Product positioning

The platform is a multi-organization learning platform delivered as one Laravel modular monolith. It combines:

1. **Organization LMS** — school, institution, or learning-provider administration and learning operations.
2. **Course commerce** — paid and free course enrollment alongside organization subscription billing.
3. **Account-level Social Network** — independent identity-based social connections, not an LMS feature.
4. **Platform administration** — global access control, plan catalog, subscription operations, and payment reconciliation.

The product is not a marketplace by default. Course purchase capability exists, but marketplace seller onboarding, creator payouts, commissions, escrow, and multi-vendor settlement are not established business capabilities and must not be implied.

## 2. Customer and actor model

| Actor | Business purpose | Main scope |
| --- | --- | --- |
| Platform operator / SUPERADMIN | Operates the SaaS platform, plans, and platform-level controls | Global |
| Organization owner | Owns an organization subscription and organization administration | One organization at a time |
| Organization admin | Manages organization operations within delegated permissions | One organization |
| Teacher | Creates and delivers learning activities for assigned classes/courses | Assigned organization resources |
| Student | Consumes learning content and participates in learning activities | Own enrollment and permitted organization resources |
| Parent / guardian | Follows linked students' learning and attendance | Explicit guardian relationships |
| Social account user | Discovers people and manages account-level relationships | Account-wide |

A user has one canonical account and may belong to multiple organizations. Organization membership and role are independent per organization. Social identity and friendships do not require an active LMS organization.

## 3. Product lines and revenue model

### 3.1 Organization subscription (B2B SaaS)

The organization subscription is the primary prepaid SaaS product, with paid access purchased for a configured period.

- Every organization starts with the permanent Free plan.
- Free is zero-cost, has no expiry, and remains available as the fallback after paid access expires.
- Paid plans are configurable by the platform operator: price, currency, billing interval, feature flags, and quota limits.
- Organization-specific feature and quota overrides may adjust the effective entitlement.
- Unlimited is a plan option whose supported quota values are null (unlimited). It is initially inactive and must be priced/configured and activated by the platform operator before checkout.
- Renewal is manual/prepaid in the current implementation; automatic recurring charging is not implemented.
- Expiry, scheduled plan changes, and Free fallback are resolved on demand. Scheduler/cron is not required for core subscription enforcement.

The current implementation supports configurable plans and entitlements; actual commercial prices, billing intervals, plan packaging, and production quotas remain business configuration, not hard-coded product promises.

### 3.2 Course sales (transactional)

The LMS supports free-course enrollment and paid-course checkout.

- Course pricing and enrollment belong to the LMS module.
- Paid enrollment is fulfilled only after trusted payment verification or authorized manual approval.
- A browser redirect alone never confirms payment.
- Subscription entitlements and course purchase entitlements are separate: owning a paid organization subscription does not implicitly mean every course is purchased, unless a future explicit rule says so.
- Course seller/beneficiary is the organization that publishes the course. New course payments use organization-direct manual bank transfer; payment proof is reviewed by an authorized organization OWNER/ADMIN. The platform does not collect course-sale funds or promise organization/instructor payouts in this launch model.
- Midtrans is reserved for platform organization-subscription payments. New course purchases cannot initialize Midtrans transactions until an organization-specific merchant or formally approved platform collection-and-settlement capability exists.
- Marketplace functions such as instructor seller accounts, commission calculation, revenue sharing, payouts, tax handling, and dispute settlement are outside the confirmed MVP scope.

### 3.3 Social Network

Social is a separate product module with account-level discovery, friendships, requests, blocks, and privacy settings.

- Social access does not depend on an LMS subscription or active organization.
- No Social monetization, paid tier, advertising model, or creator economy is currently defined.
- Future monetization must not introduce a dependency from Social into LMS subscription tables or LMS enrollment rules.

## 4. Plan and entitlement rules

The effective organization entitlement is resolved from the organization subscription:

1. Organization-specific override, when present.
2. Otherwise the current plan configuration.
3. A missing or null quota means unlimited for that quota key, subject to platform-wide technical ceilings.

Current hard-enforced quota dimensions:

- Active organization members.
- Organization courses.
- Combined attachment and owned-video storage.
- Individual attachment size and attachment count.
- Individual owned-video size and video asset count.
- Combined media-file count.

Feature flags currently cover assessments, attendance, announcements, video streaming, certificates, and reports. Other quota values must not be marketed as enforced until their corresponding write paths and counters exist.

Platform upload ceilings remain independent of plan quotas: attachments are capped at 10 MB and owned videos at 1 GB. Plan limits may be lower, not higher. Video-duration quotas are not currently enforceable because media duration is not independently probed server-side.

## 5. Billing and payment lifecycle

Supported payment methods:

- Midtrans Snap, with signed notification validation and server-side status verification. Current payment support is IDR-only and requires whole-number amounts.
- Manual bank transfer, with private proof upload and authorized review.

Core invariants:

- Pending orders never grant access.
- Payment fulfillment is idempotent and occurs only after trusted gateway verification or authorized manual approval.
- Order/plan/billing interval details are snapshotted at checkout so later plan edits do not silently rewrite an existing purchase.
- Duplicate or out-of-order payment notifications must not grant duplicate entitlements.
- Late gateway payments are routed to review/reconciliation rather than automatically granting expired access.
- Billing remains accessible to eligible organization owners/admins when LMS subscription access expires.

### No-refund policy

The product does not provide a customer-facing refund request or admin refund workflow.

- Completed payments are not refunded through the application.
- Cancellation stops the next renewal; paid access remains available until the end of the current paid period.
- No prorated refund is provided for cancellation or downgrade.
- Failed payments follow the configured payment/order expiry and reconciliation behavior.
- Duplicate payments, gateway errors, reversals, and chargebacks are handled as transaction reconciliation or external dispute records, not as a general refund feature.
- Gateway reversal/refund notifications may be recorded as externally initiated payment state changes; this does not create an application refund capability.

This policy must be reflected consistently in Web UI, API, help text, invoices, terms, and payment operations.

## 6. Upgrade, downgrade, cancellation, and expiry

- Free cannot be cancelled and has no expiry.
- Upgrading from Free reuses the current Free subscription record.
- Paid renewal and plan changes use the order's billing-interval snapshot.
- Cancellation is at period end; it does not immediately revoke already-paid access.
- Scheduled downgrades or plan changes take effect at their configured effective date.
- An expired paid subscription falls back to permanent Free without deleting organization data.
- A suspended subscription remains blocked; suspension is not silently converted to Free.
- A new checkout for an organization is blocked while an unexpired pending subscription order already exists for that organization, regardless of which organization admin initiated it.

## 7. Module responsibility map

### Core — platform foundation

Owns canonical user identity, authentication/session lifecycle, organizations, organization membership/context, and shared account infrastructure such as notification delivery.

Core must not own course, assessment, friendship, or subscription business rules.

### ACL — reusable authorization

Owns GLOBAL and ORGANIZATION role/permission definitions, assignments, evaluation, and middleware/policy integration.

- Global permissions are distinct from organization permissions.
- SUPERADMIN override is limited to registered GLOBAL permissions.
- Organization roles are scoped to one organization.
- ACL decides whether an actor may attempt an action; the owning module still validates resource ownership, tenant scope, and domain invariants.

### LMS — learning and education business

Owns academic structure, courses, lessons, enrollments, progress, assessments, assignments, attendance, announcements, learning discussions/reviews/bookmarks, certificates, reports, course commerce, organization subscription, billing, and payment fulfillment.

LMS may depend on Core and ACL contracts. It must not depend on Social internals.

### Social — account-level social product

Owns profile discovery/visibility, friend requests, friendships, blocks, and future social feed, posts, comments, reactions, sharing, and messaging.

Social may depend on Core identity and shared notification delivery. It must not depend on LMS subscriptions, course enrollment, or academic records.

### Platform operations

Platform-level plan administration, platform subscription payment review, and gateway reconciliation are Billing workflows; organization course-payment review is performed by the beneficiary organization through Billing's payment workflow. Global role administration belongs to ACL; shared platform identity belongs to Core. Navigation may be grouped under a platform dashboard without changing module ownership.

## 8. Product scope: implemented vs not yet committed

### Current MVP capabilities

- Multi-organization accounts and scoped memberships.
- Global and organization ACL.
- School administration and learning workflows.
- Course catalog, free enrollment, paid course checkout.
- Subscription plans, permanent Free fallback, configurable entitlements, and Unlimited plan definition.
- Midtrans for platform subscription payments and organization-direct manual transfer for course purchases.
- LMS learning engagement: discussions, reviews, reactions, bookmarks, notifications, and reporting/moderation workflow.
- Social Web MVP: discovery, friend lifecycle, block/unblock, and privacy settings.

### Explicitly not part of the confirmed MVP

- Marketplace seller onboarding, instructor wallets, revenue sharing, commissions, and payouts.
- Customer-facing refund requests and admin refund processing.
- Social feed, posts, comments, messaging, and creator monetization.
- Social API parity; Social remains Web-only in the current MVP.
- Coupons, promotion campaigns, affiliate/referral programs, and usage-based billing.
- Automated reminders and periodic billing notifications.

These may be considered later as separate business decisions; they are not implied by the current architecture.

## 9. Business decisions still required before commercial launch

The following are configuration or policy decisions, not reasons to expand code prematurely:

1. Final plan names, prices, currency, and billing intervals.
2. Exact feature matrix and quota values for each paid plan.
3. Course payment collection model is set for the current launch: organization-direct receipt by manual bank transfer. Platform does not collect, hold, split, or pay out course-sale proceeds. Midtrans remains for platform subscription payments only. Reconsider only through a separately approved merchant/settlement design.
4. Tax, invoice numbering, legal entity, and required invoice fields for the launch market.
5. Payment failure grace period and retry schedule, if any.
6. Chargeback/dispute handling procedure and evidence retention.
7. Data retention/export/deletion policy when an organization leaves or remains on Free.
8. Support/SLA commitments per plan.
9. Terms, privacy notice, cancellation disclosure, and no-refund policy wording.
10. Whether Social remains permanently free or receives a separate monetization model in a future phase.

See [Business Model Gap Audit](business-model-gap-audit.md) for the source-level commercial gap assessment and current IDR checkout restrictions.

Do not hard-code unresolved commercial choices into the domain model. Keep plan pricing and entitlements configurable, and add new billing behavior only after the corresponding business policy is approved.

## 10. Acceptance principles

A business capability is considered ready only when:

- Its owner module and data ownership are explicit.
- Web and API (where both are in scope) use the same domain rules and invariants.
- Authorization, tenant boundaries, and lifecycle transitions are enforced server-side.
- Entitlement limits are actually enforced at the write path before being advertised.
- Payment state is based on trusted server-side evidence and is idempotent.
- UI, API, documentation, seeders, and operational policy tell the same business story.
- Deferred capabilities are clearly labeled as deferred, not represented as implemented.
