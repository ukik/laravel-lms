# Billing Module

Billing is a first-class platform module in the modular monolith.

## Ownership

Billing owns:
- Subscription plans, organization subscriptions, lifecycle and scheduled plan changes.
- Entitlement catalog, resolution, overrides and quota definitions.
- Orders, order items, invoices, payments and payment events.
- Midtrans integration, manual payment workflows and webhooks.
- Payment fulfillment, reconciliation and billing administration.
- Billing-facing Web and API endpoints.

## Dependency direction

- Billing may depend on Core for users and organizations, and ACL for authorization.
- Core and ACL must not depend on Billing.
- LMS may consume Billing contracts/services for subscription access and entitlements.
- Billing must not depend on LMS. Course-purchase fulfillment must be exposed by an LMS-owned handler/contract, not imported into Billing.
- Social has no Billing dependency.

## Extraction rules

- Keep the existing database tables and records; do not rename tables or rewrite migrations during code extraction.
- Preserve route names, API response shapes, payment state transitions and existing authorization boundaries.
- Keep IDR-only checkout, permanent Free plan, configurable paid plans and Unlimited entitlements.
- Keep prepaid/manual renewal behavior and the no-refund product policy. External reversals and chargebacks remain reconciliation records, not a customer refund feature.
- Move existing implementations; do not maintain parallel business logic.
- Compatibility namespaces may remain temporarily as thin adapters, with an explicit removal plan.

## Status

The initial extraction audit and target ownership map are documented in `docs/architecture/billing-module-extraction.md`.
The implementation is transitional until controllers, services, models and route registration have been moved and all LMS dependencies point only to Billing contracts.
