# Business Model Gap Audit

Date: 2026-12-20
Branch: `monolit`
Scope: Corrected review of the LMS SaaS business model, organization subscription checkout, Billing boundaries, course enrollment, and payment fulfillment.

This is a source-level static audit. It is not live gateway, database, accounting, legal, or production verification.

## Executive result

The product is an **organization-based LMS SaaS**. Organizations are customers of the platform. All users are consumers of the LMS service; roles distinguish administration and learning responsibilities, not seller/buyer status.

The earlier course-commerce assumption was incorrect. Course checkout, course payment, organization-as-seller, beneficiary bank accounts, and payment-driven enrollment were not appropriate capabilities for this LMS. They have been removed from active product paths. The platform's commercial product is the organization subscription.

## Correct business behavior

### Organization subscriptions
- Every new organization receives permanent Free access.
- OWNER/ADMIN can purchase a paid organization plan.
- Paid plans are configurable by platform operators.
- Payment is prepaid through Midtrans or manual transfer to platform bank accounts.
- Paid access is granted only after trusted payment verification or platform SUPERADMIN manual approval.
- Renewal is manual/prepaid; automatic recurring charging is not implemented.
- Cancellation takes effect at the end of the paid period.
- Expired paid access falls back to permanent Free; suspended subscriptions remain blocked.

### Courses and enrollment
- Courses are internal learning resources managed inside an organization.
- Course catalog is a learning discovery interface, not a storefront.
- Enrollment is an LMS workflow and is not gated by course payment or price.
- Teachers and administrators manage learning content according to ACL permissions.
- Legacy course price/currency columns are retained as historical compatibility data for now; they are not accepted as editable input or exposed in course API serialization.
- Existing historical course-payment rows, if any, are not deleted or rewritten as part of this correction. A later gateway success notification is recorded as REVIEW for operator visibility and does not activate enrollment.

## Confirmed corrections implemented

1. Web and API LMS checkout façades accept only `ORGANIZATION_SUBSCRIPTION`; course purchase requests fail validation.
2. Billing `OrderCheckoutService` rejects all order types except organization subscriptions.
3. Billing payment initialization, proof submission/download, and manual review are scoped to organization subscription orders. Billing routes and subscription checkout remain accessible after subscription expiry, subject to active organization membership.
4. Organization payment-review queues, organization beneficiary bank-account management routes, and corresponding Web/API methods are removed.
5. Organization billing history shows only subscription orders and invoices.
6. Organization Billing manual transfers use platform bank accounts only.
7. Course management Web/API no longer accepts course price or currency.
8. Course learner catalog no longer displays prices or purchase buttons.
9. Web/API learner enrollment no longer rejects a course because of a legacy price value.
10. Payment fulfillment no longer emits course paid/reversed events; course-purchase listeners and service have been removed. A late gateway notification for a legacy non-subscription order is quarantined in REVIEW without marking the order paid or granting enrollment.
11. Existing database columns and historical financial records are retained; no destructive data migration was introduced.

## Module boundaries

| Module | Owns |
| --- | --- |
| CORE | Identity, organizations, membership, provisioning |
| ACL | Global and organization authorization |
| BILLING | SaaS plans, subscriptions, subscription orders, invoices, payments, gateways, entitlements |
| LMS | Courses, learning content, enrollment, progress, academic workflows |
| SOCIAL | Independent account-level social features |

Billing has no course-purchase, seller, beneficiary, settlement, commission, or payout responsibility. LMS consumes Billing entitlements only.

## Remaining cleanup and release gates

- Inspect legacy database rows and old order types without deleting or rewriting them.
- Confirm no remaining route, UI, controller, seeder, notification, or compatibility wrapper exposes course purchase.
- Verify renewal checkout and payment endpoints remain accessible for expired subscriptions while LMS learning features stay subscription-gated.
- Review any external clients that may still call the old mixed checkout endpoint; it now accepts subscription only.
- Confirm existing historical course-payment proof access is intentionally disabled in active UI/API paths.
- Run the configured Laravel smoke workflow after changes. Unit tests and localhost/database tests remain paused unless explicitly requested.
- Verify platform Midtrans configuration, manual bank account ownership, payment reconciliation, invoice/tax requirements, and financial retention before commercial launch.

## Explicitly not part of this LMS

- Marketplace course listings or seller accounts.
- Course checkout and payment.
- Organization beneficiary bank accounts or seller verification.
- Commission, revenue sharing, settlement, escrow, wallet, or payout.
- Payment-driven enrollment or payment-reversal-driven enrollment cancellation.

A future marketplace must be separately scoped as a different product/module and must not be inferred from LMS course functionality.
