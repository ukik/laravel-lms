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
- Canonical Billing services live in `app/Modules/Billing/Services`, including `OrderCheckoutService` for organization subscription checkout.
- Subscription access and feature middleware live in `app/Modules/Billing/Http/Middleware`; Laravel aliases register these Billing-owned classes directly. Deprecated LMS middleware subclasses remain only for compatibility.
- Payment order events live in `app/Modules/Billing/Events`; LMS owns the course-purchase listeners.
- Old LMS and `App\\Models` model/service namespaces are temporary compatibility subclasses.
- Existing database schema, migrations and data remain unchanged.

## Remaining extraction

Payment, Midtrans webhook, and platform plan administration controllers are now Billing-owned; the platform plan view is also under Billing. The organization billing Web/API controllers remain in LMS as transport adapters because their checkout action still handles LMS course purchases. Paid organization-subscription order creation is now delegated to Billing's `OrderCheckoutService`; LMS course validation remains outside Billing. These controllers now consume canonical Billing models and services. The remaining work is to extract the organization billing transport/actions into Billing-owned controllers and reduce LMS checkout to a course-purchase use case. Billing payment configuration and Free/Unlimited plan seeders have canonical ownership under Billing. Root route composition includes dedicated `routes/billing_api.php` and `routes/billing_web.php`. LMS should ultimately consume only Billing's public entitlement/access contracts. See `docs/architecture/billing-module-extraction.md` for the staged plan and verification limits.
