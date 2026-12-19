# Billing–Core Integration and Operational Readiness Audit

Date: 2026-12-20  
Branch: `monolit`

## Scope

Static review of Billing and Core module boundaries, organization provisioning, subscription lifecycle, payment fulfillment, Midtrans verification, manual bank transfer, route authorization, storage configuration, and financial record schema.

No unit tests, localhost tests, live database diagnostics, Midtrans sandbox transactions, or production payment transactions were run.

## Findings and changes applied

### 1. Core must not construct Billing records directly

**Finding:** `Core\\Services\\OrganizationProvisioningService` imported LMS compatibility models to create the Free plan and organization subscription. This violated the new Billing ownership boundary.

**Change:**
- Core now emits `Core\\Events\\OrganizationProvisioned` after creating the organization, ACL roles, and owner membership.
- Billing registers `BillingModuleServiceProvider` and listens through `Billing\\Listeners\\ProvisionOrganizationSubscription`.
- `Billing\\Services\\OrganizationSubscriptionProvisioner` creates or reuses the permanent Free plan and provisions the organization's first subscription.
- The event is handled synchronously inside Core's existing database transaction. A Billing provisioning failure therefore rolls back organization provisioning rather than leaving a successfully-created organization without its initial subscription.
- The provisioning service locks the organization row and is idempotent for an organization that already has a subscription.

Core no longer imports LMS or Billing models/services to create subscriptions. The shared `App\\Models\\Organization` retains Eloquent relationships to the canonical Billing models for cross-module read access.

### 2. Payment fulfillment must be atomic

**Finding:** Payment status was committed before subscription activation or LMS course fulfillment. A failure in downstream fulfillment could leave a PAID payment without the corresponding entitlement/enrollment. Gateway retries could repair some Midtrans cases, but manual-payment recovery was less reliable.

**Change:**
- Subscription activation now runs inside the same transaction as the PAID payment/order/invoice transition.
- Course purchase paid/reversed events are dispatched synchronously inside that transaction. LMS listeners perform their database changes before commit.
- If downstream fulfillment fails, the transaction rolls back payment state and its related domain changes together. A manual payment remains eligible for review/retry; a gateway callback can be retried.
- Course enrollment fulfillment is idempotent for an existing enrollment.

This deliberately uses synchronous domain events in the modular monolith. It does not introduce a queue dependency or a distributed transaction.

### 3. Canonical ownership and route authorization

Static review confirms:
- Billing owns plans, subscriptions, orders, order items, invoices, payments, payment events, Midtrans integration, payment fulfillment, entitlements, and Billing Web/API controllers.
- Core owns organization identity, membership, and provisioning lifecycle.
- LMS owns course-purchase eligibility and course enrollment fulfillment.
- Platform payment and plan administration controllers perform explicit SUPERADMIN checks.
- Organization payment actions verify active organization, order ownership, payer/reviewer role, and payment state.
- Proof downloads use authenticated controller actions and the configured storage disk.
- Billing API routes are composed from `routes/billing_api.php`; Billing Web routes are composed from `routes/billing_web.php`.
- Subscription and feature middleware aliases resolve to Billing-owned middleware.

### 4. Payment verification and state handling

Static review confirms:
- Midtrans notifications are checked using the configured signature key.
- The application performs an authenticated Midtrans status lookup and compares order, transaction, amount, and configured merchant identity before processing.
- Payment/order rows are locked during state transitions.
- Late successful payments are sent to REVIEW rather than automatically granting access.
- Manual proof submission is constrained by order ownership, organization, payment method, expiry, and file type/size.
- Manual review records actor and event history.
- The configured payment proof disk defaults to the private local disk.
- The application has no customer-facing refund workflow, consistent with the product decision. External gateway refund/reversal and chargeback states are recorded/reconciled separately.

## Production readiness gaps (not silently treated as complete)

1. **Gateway credentials and callback:** production must configure `MIDTRANS_SERVER_KEY`, `MIDTRANS_SIGNATURE_KEY`, `MIDTRANS_MERCHANT_ID`, and `MIDTRANS_IS_PRODUCTION=true`. Configure the Midtrans notification URL as `https://<application-domain>/api/payments/midtrans/notification` and verify it against the deployed route.
2. **Bank transfer recipients:** configure `LMS_PLATFORM_BANK_ACCOUNTS` for organization subscription payments and organization-specific bank accounts for course purchases. Confirm account ownership and operational reconciliation procedures.
3. **Proof storage:** keep `LMS_PAYMENT_PROOF_DISK` on a private, non-public disk. Configure backups, access controls, retention, and restore procedures. Do not expose the proof directory through a public web root.
4. **Tax/accounting compliance:** current invoices are operational billing records. They do not yet implement tax identity, tax calculation, legally compliant invoice numbering/format, withholding, or jurisdiction-specific e-invoice integration. Confirm local accounting requirements before treating them as tax invoices.
5. **Financial retention:** the current schema uses cascading deletion from organizations to orders and related financial records. Organization soft deletion protects ordinary deletion, but force deletion can cascade into financial history. Production policy should prohibit force deletion or introduce archival/restrictive retention controls before allowing it.
6. **Operational monitoring:** monitor webhook failures, payments in REVIEW, late payments, chargeback reconciliation, storage failures, and mismatched gateway notifications. Define an operator escalation and reconciliation SLA.
7. **Live verification:** execute controlled Midtrans sandbox tests and a production readiness sign-off for success, pending, deny, expire, duplicate notification, late payment, and chargeback scenarios before enabling live payments.

## Business behavior retained

- Free plan is permanent and does not expire.
- Paid plans are prepaid and renewed manually; automatic recurring billing is not implemented.
- No customer refund request or administrator refund workflow is provided.
- Cancellation stops the next renewal; the paid period remains active through its end.
- Subscription expiry is resolved lazily on organization requests; a scheduler is not required for access enforcement.
- Unlimited plan quotas represented by null remain subject to platform technical ceilings.

## Verification status

- Prior Laravel Runtime Smoke Checks workflow #1079 passed before this audit's final changes: https://github.com/ukik/laravel-lms/actions/runs/50534699980
- Laravel Runtime Smoke Checks workflow #1094 passed after the code changes: https://github.com/ukik/laravel-lms/actions/runs/50537997686. Composer validation, PHP syntax, route registration, Blade compilation, and migration verification all succeeded.
- No unit tests, localhost tests, live database diagnostics, Midtrans sandbox, or production payment tests were run.
- `main` remains unchanged.
