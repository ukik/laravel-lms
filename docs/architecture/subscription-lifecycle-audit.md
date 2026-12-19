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
4. **Refund/chargeback outcomes require operator reconciliation — workflow implemented; policy remains open.** Web/API operator actions now record partial refund/chargeback outcomes and confirm full refund/chargeback states. Partial outcomes deliberately do not change access automatically; a product policy for prorating or retaining access, plus chargeback reversal handling, remains necessary before production launch.
5. **No live gateway verification was performed.** Midtrans credentials, real callbacks, bank transfer, refunds, and race scenarios were not exercised in this static audit.

## Billing interval snapshot implementation

- Migration: `2026_12_19_000049_add_scheduled_billing_interval_snapshot_to_organization_subscriptions.php`.
- `organization_subscriptions.scheduled_billing_interval_days` stores the purchased duration for a scheduled plan change.
- `SubscriptionService` reads the checkout snapshot from the order item metadata instead of trusting a mutable plan duration at payment time.
- Immediate Free upgrades, new paid subscriptions, and same-plan renewals calculate their period from the order snapshot.
- Scheduled plan changes retain their own duration until `OrganizationSubscriptionResolver` applies them.
- Cancellation and suspension clear the pending duration snapshot together with the scheduled plan.
- Legacy orders and scheduled changes without a snapshot fall back to the plan's current interval for compatibility.

## Refund and chargeback reconciliation implementation

- Midtrans refund/cancel requests now re-fetch the transaction status and verify the returned order ID, gross amount, and currency against the local order before making a gateway mutation. Webhook status verification uses the notification transaction ID (required by DANA/ShopeePay status lookup) and verifies it against the returned transaction record.
- Gateway cancellation is limited to pending/capture/authorize transactions. Refund requests are limited to settled transactions and supported payment channels; an already recorded refund amount blocks a second full-refund request.
- Refund requests keep the stable payment-specific `refund_key`. When Midtrans reports `refund` but has not supplied `bank_confirmed_at`, the payment remains `REFUND_PENDING`; the UI/API prevent another refund request while waiting for bank confirmation.
- Verified webhook snapshots retain transaction status, cumulative refund amount, and sanitized refund references/confirmation metadata. A change from one gateway state to another is recorded even if the local payment remains `REVIEW`.
- A bank-confirmed full refund is automatically finalized. Partial refunds and chargebacks remain in `REVIEW` for explicit SUPERADMIN reconciliation; they are never silently treated as full refunds.
- New Web route `POST /platform/payments/{payment}/reconcile` and API route `POST /api/admin/payments/{payment}/reconcile` support:
  - `FULL_REFUND_CONFIRMED`: requires the latest verified Midtrans state to be `refund`, then revokes the purchased access and records the operator reason/reference.
  - `CHARGEBACK_CONFIRMED`: requires the latest verified Midtrans state to be `chargeback`, marks the payment/order/invoice as `CHARGEBACK`, and revokes the purchased access.
  - `PARTIAL_REFUND_RECORDED`: requires `partial_refund`, a reference, and an amount no greater than Midtrans' cumulative refund amount. It records the operator decision but deliberately leaves access unchanged and the case open for a separate product/access policy decision.
  - `PARTIAL_CHARGEBACK_RECORDED`: requires `partial_chargeback`, a reference, and a partial amount below the original payment (and within the gateway-reported amount when available). It records the operator decision but does not automatically change access.
  - `EXTERNAL_REFUND_CONFIRMED`: supports channels that must be refunded outside the application. It requires Midtrans still to report an unrefunded settlement, plus an operator-verified external refund reference; the action then revokes access.
- Terminal `REFUNDED` and `CHARGEBACK` states cannot be downgraded by stale webhook retries.
- Operators must verify the refund/chargeback reference in the Midtrans dashboard before confirming a manual reconciliation action.

## Remaining refund/chargeback policy limitations

- Partial refunds and partial chargebacks do not currently prorate subscription time, course access, or entitlements. The case remains open in the reconciliation queue after its amount/reference is recorded.
- Chargeback reversal/dispute-won restoration is not automated. Do not restore access merely from an unverified operator note; it requires a separately designed verified reversal workflow.
- Refund support remains dependent on the payment channel and Midtrans merchant enablement. Unsupported channels can be refunded outside this application and then confirmed through the external-refund reconciliation action, after the operator verifies that the funds were actually returned.
- The reconciliation UI/API are SUPERADMIN-only. Organization-level manual transfer refund confirmation remains a separate flow.

## Verification status

- Automated unit/integration/concurrency/security tests remain paused by project decision and were not run.
- The Laravel Runtime Smoke Checks workflow previously failed at Composer package discovery because of the PHP parse error in signed video authorization. That source issue has been corrected; the workflow for the latest commit must complete successfully before the branch can be considered smoke-verified.
- A passing smoke workflow would still not replace payment sandbox tests, negative authorization tests, or concurrency tests.
- `main` was not modified.
