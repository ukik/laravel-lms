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

## Current implementation

- Canonical Billing models live in `app/Modules/Billing/Models`.
- Canonical Billing services live in `app/Modules/Billing/Services`.
- Payment order events live in `app/Modules/Billing/Events`; LMS owns the course-purchase listeners.
- Old LMS and `App\\Models` model/service namespaces are temporary compatibility subclasses.
- Existing database schema, migrations and data remain unchanged.

## Remaining extraction

Payment, Midtrans webhook, and platform plan administration controllers are now Billing-owned; the platform plan view is also under Billing. The mixed organization billing checkout controllers remain in LMS until course-purchase order creation is separated from subscription checkout. Billing payment configuration and Free/Unlimited plan seeders now have canonical ownership under Billing. Root route composition now includes dedicated `routes/billing_api.php` and `routes/billing_web.php`. Subscription/order/checkout endpoints that still share a controller with LMS course purchases remain in legacy LMS routes until checkout responsibilities are split. LMS should ultimately consume only Billing's public entitlement/access contracts. See `docs/architecture/billing-module-extraction.md` for the staged plan and verification limits.
