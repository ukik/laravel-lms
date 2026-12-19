# Billing Module Extraction and Boundary Audit

Status: Corrected LMS SaaS boundary
Branch: `monolit`

## Product context

The platform is an organization-based LMS SaaS, not a course marketplace. Organizations are customers of the platform. All users consume the LMS service; their roles define administration and learning permissions, not seller status.

Organization subscription is the only commercial product and the only supported Billing order type.

## Canonical Billing ownership

Billing owns:
- Subscription plans and organization subscriptions.
- Subscription lifecycle, scheduled plan changes, and Free fallback.
- Subscription orders, order items, invoices, payments, and payment events.
- Midtrans and platform manual bank-transfer integrations.
- Payment proof handling, platform review, and gateway reconciliation.
- Entitlements, quota definitions, and effective entitlement resolution.
- Platform billing Web/API endpoints.

Canonical implementation remains under `app/Modules/Billing`.

## Module dependencies

- Billing depends on Core identity/organization contracts and ACL authorization.
- Core provisions organizations and emits `OrganizationProvisioned`; Billing provisions the permanent Free subscription synchronously in that transaction.
- LMS consumes Billing subscription entitlements and access middleware.
- Billing does not depend on LMS.
- LMS owns course content and enrollment workflows. Enrollment is never fulfilled or revoked by a payment event.
- Social remains independent from Billing and LMS subscriptions.

## Checkout and payment invariants

- The legacy LMS Web/API checkout façades accept only `ORGANIZATION_SUBSCRIPTION`.
- `OrderCheckoutService` independently rejects every other order type.
- Payment initialization, manual proof submission/download, platform manual review, and payment fulfillment accept subscription orders only.
- Manual bank transfer uses platform bank accounts only.
- Organization beneficiary bank-account configuration and organization course-payment review routes have been removed.
- Billing order and invoice history shown to organizations is restricted to subscription transactions.
- Payment fulfillment activates subscription state only.
- A legacy non-subscription gateway notification is recorded as a payment in `REVIEW` with an audit event; it does not mark the order paid or grant LMS access.

## LMS course and enrollment boundary

- Course management Web/API no longer accepts price or currency input.
- Legacy course price/currency columns are retained for compatibility/history, are hidden from course serialization, and do not affect enrollment.
- Course catalog is a learning discovery interface, not a storefront.
- Web/API enrollment uses LMS rules and organization permissions.
- Course purchase service, payment listeners, and Billing course paid/reversed events have been removed.
- Existing historical course-payment rows and financial records are retained. No destructive data migration is included in this correction.

## Routes and UI

- `routes/billing_api.php` and `routes/billing_web.php` own Billing routes.
- LMS retains only a subscription checkout façade for compatibility.
- Organization billing UI displays subscription orders and invoices only.
- Course catalog displays learning content and enrollment actions only.
- No seller, beneficiary, course checkout, commission, settlement, wallet, or payout UI/API is part of this product.

## Compatibility and migration policy

Existing tables and historical rows are retained to avoid destructive schema/data changes. Unsupported legacy course-payment records are not actionable through current application flows. Any future archival or cleanup must first inspect actual records and define a retention/reconciliation policy.

## Verification limits

This is a static source-level boundary correction. It does not certify:
- Existing production database contents or legacy payment records.
- Browser/UI behavior against a running application.
- Midtrans sandbox or production transactions.
- MySQL/MariaDB migration compatibility.
- Automated authorization or concurrency regression tests.

Unit tests, localhost, and database tests remain paused unless explicitly requested.
