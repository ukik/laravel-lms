# Billing Module

Billing is a first-class platform module in the modular monolith.

## Ownership

Billing owns:
- Subscription plans, organization subscriptions, lifecycle and scheduled plan changes.
- Entitlement catalog, resolution, overrides and quota definitions.
- Organization-subscription orders, order items, invoices, payments and payment events.
- Platform Midtrans integration, manual subscription payment workflows and webhooks.
- Subscription payment fulfillment, reconciliation and billing administration.
- Billing-facing Web and API endpoints.

Billing does not own course commerce. Organization subscription is the only supported commercial order type.

## Dependency direction

- Billing may depend on Core for users and organizations, and ACL for authorization.
- Core provisioning services and ACL must not call Billing services or own Billing records.
- LMS consumes Billing contracts/services for subscription access and entitlements.
- LMS does not create course-purchase orders or delegate enrollment to payment fulfillment.
- Billing must not depend on LMS.
- Social has no Billing dependency.

## Extraction rules

- Keep existing database tables and historical records; do not destructively rewrite migrations as part of this boundary correction.
- Preserve subscription route names, API response shapes, payment state transitions, and authorization boundaries where practical.
- Keep IDR-only checkout, permanent Free plan, configurable paid plans, and Unlimited entitlements.
- Keep prepaid/manual renewal behavior and the no-refund product policy. External reversals and chargebacks remain reconciliation records, not a customer refund feature.
- Move existing implementations; do not maintain parallel business logic.
- Compatibility namespaces may remain temporarily as thin adapters.

## Current implementation

- Canonical Billing models live in `app/Modules/Billing/Models`.
- Canonical Billing services live in `app/Modules/Billing/Services`.
- `OrderCheckoutService` rejects order types other than `ORGANIZATION_SUBSCRIPTION`.
- Payment initialization, proof handling, and manual review are restricted to organization subscription orders.
- Platform bank accounts are the only manual-transfer beneficiaries.
- Core emits `OrganizationProvisioned`; Billing provisions the permanent Free subscription inside the organization-creation transaction.
- Existing database schema and historical data are retained. Legacy course-commerce rows are not part of active Billing flows.

## Compatibility boundary

Billing routes are composed through `routes/billing_api.php` and `routes/billing_web.php`. LMS retains a legacy checkout façade for organization subscription orders only; it rejects course purchase types. Course enrollment is an LMS workflow independent of payment.

Operational readiness findings and production gates are tracked in `docs/architecture/production-readiness-audit.md`.
