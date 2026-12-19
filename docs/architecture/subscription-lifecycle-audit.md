# Subscription and Billing Lifecycle Audit

Date: 2026-12-19
Branch: `monolit`

## Scope

Static review of subscription provisioning, checkout, payment fulfillment, Midtrans notification handling, cancellation, expiry resolution, Free fallback, plan administration, and the Web/API billing entry points. This is not a live payment test or a runtime security certification.

## Existing safeguards confirmed

- Every organization is provisioned with a permanent Free subscription; Free has no expiry and cannot be cancelled through the normal subscription flow.
- Paid subscription checkout is restricted to organization OWNER/ADMIN roles and excludes the Free plan.
- Checkout serializes on the organization row and stores the selected plan and billing interval in the order item metadata.
- Payment fulfillment locks payment and order rows, verifies payable/expiry rules, and activates purchased access in the same transaction as the PAID transition.
- Midtrans notifications are signature-checked and re-verified against the Midtrans status API before fulfillment.
- Late Midtrans payments are flagged for reconciliation rather than automatically granting access.
- Subscription activation locks the order and organization, and tracks `subscription_activated_at` to make repeated notifications idempotent.
- Expiry, scheduled changes, and fallback to permanent Free are resolved lazily by `OrganizationSubscriptionResolver`; a scheduler is not required for normal expiry handling.
- Cancellation is represented as CANCELLED until the paid period ends; suspended subscriptions remain blocked rather than silently falling back to Free.

## Confirmed fixes in this audit

1. **Duplicate subscription checkout across organization admins:** the previous Web and API checks were scoped to the purchasing user and same plan item. Two different admins could create concurrent pending subscription orders for the same organization. Both checkout paths now block any unexpired pending organization-subscription order for that organization, regardless of which admin created it. Course purchase duplicate checks remain user/item-specific.
2. **Cancellation/payment race:** cancellation previously updated the subscription without locking the organization/subscription rows. It now uses a transaction and organization-first row locking, matching payment activation's lock order.
3. **Manual proof approved after order expiry:** the API review path previously rejected all approvals after order expiry, even when the manual proof had been submitted before expiry. It now permits review when `submitted_at <= order.expires_at`, matching the Web flow and the fulfillment service's existing rule. A proof submitted after expiry remains ineligible.
4. **PHP syntax failure in signed video authorization:** CI exposed double-escaped fully-qualified namespaces in `VideoController.php`. The namespace separators have been corrected.

## Remaining audit findings

1. **Plan term snapshot — fixed in this audit.** Web and API checkout already snapshot `billing_interval_days` into order-item metadata. Subscription activation now consumes that snapshot for immediate activation, same-plan renewal, and scheduled plan changes. Scheduled changes persist `scheduled_billing_interval_days` on the subscription row and the resolver uses it when the change takes effect. Existing orders/scheduled changes without a snapshot retain a backward-compatible fallback to the current plan interval.
2. **Plan PATCH semantics — fixed in this audit.** Web and API plan controllers now validate update fields with `sometimes` rules and preserve omitted scalar fields, activation flags, and entitlement JSON/arrays. Explicitly sending an empty/null feature or limit payload clears that configuration. Free-plan invariants are evaluated against the merged existing-plus-updated values, and the reserved Free slug remains immutable. Create operations still require their core plan fields.
3. **Manual payment review implementations are duplicated.** Web and API flows are similar but not identical. Keep their eligibility, approval, rejection, and audit-event rules aligned.
4. **Refund/chargeback outcomes require operator reconciliation.** Partial refunds and chargebacks are moved to REVIEW rather than automatically calculating partial access or entitlement adjustments. This is a deliberate fail-safe, but operational policy and UI handling should be completed before production payment launch.
5. **No live gateway verification was performed.** Midtrans credentials, real callbacks, bank transfer, refunds, and race scenarios were not exercised in this static audit.

## Billing interval snapshot implementation

- Migration: `2026_12_19_000049_add_scheduled_billing_interval_snapshot_to_organization_subscriptions.php`.
- `organization_subscriptions.scheduled_billing_interval_days` stores the purchased duration for a scheduled plan change.
- `SubscriptionService` reads the checkout snapshot from the order item metadata instead of trusting a mutable plan duration at payment time.
- Immediate Free upgrades, new paid subscriptions, and same-plan renewals calculate their period from the order snapshot.
- Scheduled plan changes retain their own duration until `OrganizationSubscriptionResolver` applies them.
- Cancellation and suspension clear the pending duration snapshot together with the scheduled plan.
- Legacy orders and scheduled changes without a snapshot fall back to the plan's current interval for compatibility.

## Verification status

- Automated unit/integration/concurrency/security tests remain paused by project decision and were not run.
- The Laravel Runtime Smoke Checks workflow previously failed at Composer package discovery because of the PHP parse error in signed video authorization. That source issue has been corrected; the workflow for the latest commit must complete successfully before the branch can be considered smoke-verified.
- A passing smoke workflow would still not replace payment sandbox tests, negative authorization tests, or concurrency tests.
- `main` was not modified.
