# Billing Module Extraction Audit

## Decision

Billing is a first-class, independent module under `app/Modules/Billing`. The application remains a modular monolith: one Laravel application, one deployment and one database.

## Baseline

- Branch: `monolit`
- Baseline commit: `0bff43eaca12e1906c5dbe0b1a572e179b76532a`
- The latest baseline smoke workflow (#1020) completed successfully.
- No unit tests, localhost tests, live database checks or real payment transactions were run as part of this extraction audit.

## Current source ownership findings

Billing behavior is currently split across:
- `app/Modules/LMS/Http/Controllers/Api/BillingController.php`
- `app/Modules/LMS/Http/Controllers/Api/PaymentController.php`
- `app/Modules/LMS/Http/Controllers/Api/MidtransWebhookController.php`
- `app/Modules/LMS/Http/Controllers/Api/PlatformPlanController.php`
- `app/Modules/LMS/Http/Controllers/Web/BillingController.php`
- `app/Modules/LMS/Http/Controllers/Web/PlatformPlanController.php`
- `app/Modules/LMS/Services/SubscriptionService.php`
- `app/Modules/LMS/Services/PaymentFulfillmentService.php`
- `app/Modules/LMS/Services/MidtransService.php`
- `app/Modules/LMS/Services/SubscriptionEntitlementService.php`
- `app/Modules/LMS/Services/SubscriptionEntitlementCatalog.php`
- `app/Modules/LMS/Services/OrganizationSubscriptionResolver.php`
- Billing Eloquent models currently live in `app/Modules/LMS/Models`, with deprecated `App\\Models` compatibility subclasses.
- Billing views currently live in `resources/views/lms/billing` and `resources/views/lms/platform/plans.blade.php`.
- Billing migrations and plan seeders are registered in the global Laravel migration/seeder locations.
- Billing routes are currently mounted through `routes/web.php`, `routes/web_lms.php`, `routes/api.php` and `routes/api_lms.php`.

## Important dependency issue

`PaymentFulfillmentService` currently fulfills both subscription orders and LMS course-purchase orders by calling the LMS-owned `CoursePurchaseService`. This is a real reverse dependency. Before the Billing service is moved, course fulfillment must be inverted through an LMS-owned event/listener or contract so Billing never imports LMS implementation classes.

The subscription access middleware and LMS quota enforcement consume Billing entitlements. They must become consumers of Billing's public service contract, not owners of billing logic.

## Target layout

```text
app/Modules/Billing/
  Contracts/
  DTOs/
  Enums/
  Events/
  Http/Controllers/Api/
  Http/Controllers/Web/
  Http/Middleware/
  Jobs/
  Listeners/
  Models/
  Providers/
  Services/
  Database/Seeders/
resources/views/billing/
routes/billing_web.php
routes/billing_api.php
```

The existing table names, columns, data and migration history remain unchanged during extraction. Migration files can be relocated only in a separate reviewed change if Laravel migration ordering and deployment history are guaranteed unchanged; the default is to keep them in `database/migrations`.

## Extraction sequence

1. **Dependency inversion:** move course-purchase fulfillment behind an LMS-owned event/handler; define Billing public contracts for subscription state and entitlements.
2. **Domain ownership:** move Billing models and services into `App\\Modules\\Billing`; retain old LMS/App model namespaces only as thin compatibility adapters until all consumers are migrated.
3. **Transport ownership:** move Web/API billing controllers and webhook handling; mount Billing route files from the application composition root while preserving all existing route names, paths, middleware and response contracts.
4. **Provider/configuration:** register Billing provider, payment configuration and module-owned bindings; remove billing-specific registration from LMS.
5. **Presentation and seeders:** move billing views and plan seeders to Billing ownership without changing public view/route behavior or seed data.
6. **Boundary audit:** search for all remaining references from LMS/Core/Social to Billing implementation classes; only documented public contracts may remain.
7. **Verification:** use repository CI smoke checks. Unit tests and localhost/live-payment testing remain deferred per project instruction.

## Business invariants to preserve

- Free is permanent and does not expire.
- Paid plans have configurable price, duration, features and quotas.
- Unlimited remains inactive until configured and activated by Superadmin.
- Effective entitlement precedence remains organization override, then plan.
- Null quota means unlimited within platform technical ceilings.
- Checkout is IDR-only and requires positive whole-number amounts.
- Renewal is prepaid/manual; no automatic recurring billing is implied.
- No customer refund workflow or refund policy is introduced. Gateway reversals and chargebacks are handled as reconciliation records.
- Cancellation ends access at the end of the already-paid period; no prorated refund.
- Existing payment fulfillment, idempotency, row locking and tenant checks must be retained.

## Dependency inversion implemented

Billing no longer calls LMS's `CoursePurchaseService` directly and no longer updates LMS course enrollments itself when a payment is reversed.

- Billing publishes `PaymentOrderPaid` and `PaymentOrderReversed` events with an order identifier.
- Events are scheduled with Laravel `DB::afterCommit`, so LMS fulfillment runs only after the payment/order transaction commits, including when called inside an outer transaction.
- LMS registers its own listeners through `LMSModuleServiceProvider`.
- Course-purchase payment listeners were removed; LMS enrollment is independent of Billing payment fulfillment.
- `RevokeCoursePurchase` delegates course access cancellation to the LMS-owned service.
- Subscription activation remains in the subscription domain and is not sent through the LMS course-purchase listener.

This establishes the correct dependency direction: LMS listens to Billing events; Billing does not import LMS course-purchase services or enrollment models.

## Domain ownership extraction implemented

The seven Billing Eloquent models now have canonical ownership under `App\\Modules\\Billing\\Models`:
- `Order`, `OrderItem`, `Invoice`
- `Payment`, `PaymentEvent`
- `SubscriptionPlan`, `OrganizationSubscription`

The core Billing services now have canonical ownership under `App\\Modules\\Billing\\Services`:
- `SubscriptionService`
- `PaymentFulfillmentService`
- `MidtransService`
- `SubscriptionEntitlementService`
- `SubscriptionEntitlementCatalog`
- `OrganizationSubscriptionResolver`

The former `App\\Modules\\LMS\\Models`, `App\\Modules\\LMS\\Services`, and `App\\Models` billing names remain thin compatibility subclasses. Existing tables, columns, migrations, seeders and records are unchanged. Billing models now relate to other Billing models directly, while Organization and User remain Core dependencies.

## Latest repository smoke verification

- Workflow run #1079 completed successfully: https://github.com/ukik/laravel-lms/actions/runs/50534699980
- Covered Composer manifest validation, dependency installation, PHP syntax, Laravel route registration, Blade compilation and migration verification.
- Unit tests, localhost runtime tests, live database diagnostics and live payment transactions remain intentionally unrun per project instruction.

## Current status

Billing domain models and services have been moved to the Billing namespace. Course-purchase fulfillment is event-driven in the correct direction. The payment API controller, Midtrans webhook controller, and Web/API platform plan administration controllers now live under Billing and are mounted directly from the application route composition. The platform plan view is owned under `resources/views/billing/platform/plans.blade.php`; the old LMS view path is a compatibility include. Organization Billing checkout façades accept organization subscription orders only. Course purchase checkout is not part of the LMS product. Billing payment configuration now lives in `config/billing.php`; `config/lms.php` remains a compatibility alias. Free and Unlimited plan seeders now have canonical classes under `App\\Modules\\Billing\\Database\\Seeders`, with legacy global seeder subclasses preserving `DatabaseSeeder` compatibility. Dedicated `routes/billing_api.php` and `routes/billing_web.php` now own the public Midtrans callback, authenticated platform payment/plan APIs, organization subscription payment proof routes, and platform plan Web routes. The root route files include these Billing route files. Existing paths and middleware are preserved. The legacy `/checkout` endpoint remains as a subscription-only compatibility façade. It accepts only `ORGANIZATION_SUBSCRIPTION`; course purchase types fail validation. Billing's `OrderCheckoutService` independently rejects every order type except organization subscriptions. Billing therefore does not import LMS course models or purchase policies. Organization billing API read/cancel actions live in `Billing\\Http\\Controllers\\Api\\OrganizationBillingController`; organization billing Web screens and payment actions live in `Billing\\Http\\Controllers\\Web\\OrganizationBillingController`. Organization billing Blade views (`index`, `manual`, `review`, `reconciliation`) are canonical under `resources/views/billing/organization`; previous LMS view paths remain compatibility includes. `routes/billing_api.php` and `routes/billing_web.php` own the Billing endpoints, including platform subscription payment administration; LMS route files retain only the subscription checkout façade. Subscription access and feature middleware have moved to `App\\Modules\\Billing\\Http\\Middleware`, and `bootstrap/app.php` registers Billing classes directly; old LMS middleware classes are thin deprecated compatibility subclasses. The canonical Billing extraction is complete. The remaining LMS checkout façade creates organization subscription orders only; no course-purchase workflow remains. Legacy LMS/App model, service, controller, middleware and view paths remain thin adapters to avoid breaking existing route names and internal imports; removing them is a separate breaking-change cleanup after external consumers are confirmed migrated. No duplicate billing business logic is intended to remain outside Billing. No unit tests, localhost tests, database checks or live payment tests were run.


## Core integration follow-up

Core organization provisioning now emits `App\\Modules\\Core\\Events\\OrganizationProvisioned`. Billing's registered module provider listens and provisions the permanent Free subscription through `OrganizationSubscriptionProvisioner` inside the same database transaction. Core provisioning no longer imports LMS/Billing subscription models; the shared Organization model retains read relationships to Billing records. Payment status transitions and downstream subscription/course fulfillment now share one transaction; synchronous LMS domain listeners must succeed before the payment transaction commits. See `docs/architecture/billing-core-operational-readiness-audit.md` for operational production gates.


## Corrected product boundary

The earlier course-commerce references in this extraction history are superseded. This application is an LMS SaaS, not a course marketplace. Organization subscriptions are the only commercial orders. Course purchase service/listeners/events have been removed; enrollment remains an LMS workflow. Organization seller profiles, beneficiary bank accounts, course settlement, commissions, wallets, and payouts are out of scope. Existing database schema and historical course-commerce records are retained for compatibility and are not activated by current routes.
