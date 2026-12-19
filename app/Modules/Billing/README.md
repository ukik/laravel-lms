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
- Core provisioning services and ACL must not call Billing services or own Billing records. The shared `App\\Models\\Organization` may expose read relationships to canonical Billing models.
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
- Canonical Billing services live in `app/Modules/Billing/Services`, including `OrderCheckoutService` for all order, invoice and payment-row creation. The caller supplies a domain-owned item resolver closure, so Billing can create course-purchase orders without importing LMS course models or policies.
- Subscription access and feature middleware live in `app/Modules/Billing/Http/Middleware`; Laravel aliases register these Billing-owned classes directly. Deprecated LMS middleware subclasses remain only for compatibility.
- Payment order events live in `app/Modules/Billing/Events`; LMS owns the course-purchase listeners.
- Core emits `OrganizationProvisioned`; Billing listens synchronously and provisions the permanent Free subscription within the organization-creation transaction. Core provisioning no longer imports Billing or LMS subscription models; its shared Organization model exposes read relationships to canonical Billing models.
- Old LMS and `App\\Models` model/service namespaces are temporary compatibility subclasses.
- Existing database schema, migrations and data remain unchanged.

## Compatibility boundary

Payment, Midtrans webhook, platform plan administration, organization billing API read/cancel actions, and organization billing Web/payment actions are Billing-owned. Organization billing Blade views are canonical under `resources/views/billing/organization`; legacy LMS paths are compatibility includes. Dedicated `routes/billing_api.php` and `routes/billing_web.php` own Billing routes. LMS retains only the legacy mixed `/checkout` entry point as a compatibility façade: subscription orders are delegated to Billing, while course eligibility is evaluated by LMS and order/invoice/payment persistence is delegated to Billing. Billing payment configuration and Free/Unlimited plan seeders have canonical ownership under Billing. LMS middleware aliases resolve directly to Billing-owned access/feature middleware. Legacy LMS/App model, service, controller and middleware names remain thin adapters only; they contain no duplicate billing business logic. They can be removed in a separate breaking-change cleanup after external callers are confirmed migrated. See `docs/architecture/billing-module-extraction.md` for the architecture and verification limits.


Operational readiness findings and production gates are tracked in `docs/architecture/billing-core-operational-readiness-audit.md`.


## Course payment settlement boundary

- Launch course sales use organization-direct manual bank transfer. The organization publishing the course is the direct seller/beneficiary and configures the recipient bank account.
- Platform Midtrans is reserved for organization subscription payments.
- New course Midtrans initialization is blocked in Billing Web and API controllers. Existing already-initialized course transactions can be resumed only to avoid stranding an in-flight payment.
- Billing records manual review and payment events; LMS owns course enrollment fulfillment through Billing payment events.
- No platform course-fund collection, escrow, split payment, commission, wallet, or payout is implemented.
- See `docs/architecture/course-payment-settlement-policy.md` for roles, operational gates, and future expansion requirements.
