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
4. **Refund feature removed; chargeback handling retained.** The application does not provide refund requests, manual refund confirmation, or external refund reconciliation. Midtrans-originated refund/reversal notifications are treated only as externally reported payment state and are not initiated by LMS operators. Chargebacks remain separately reviewable.
5. **No live gateway verification was performed.** Midtrans credentials, real callbacks, bank transfer, chargeback notifications, and race scenarios were not exercised in this static audit.

## Billing interval snapshot implementation

- Migration: `2026_12_19_000049_add_scheduled_billing_interval_snapshot_to_organization_subscriptions.php`.
- `organization_subscriptions.scheduled_billing_interval_days` stores the purchased duration for a scheduled plan change.
- `SubscriptionService` reads the checkout snapshot from the order item metadata instead of trusting a mutable plan duration at payment time.
- Immediate Free upgrades, new paid subscriptions, and same-plan renewals calculate their period from the order snapshot.
- Scheduled plan changes retain their own duration until `OrganizationSubscriptionResolver` applies them.
- Cancellation and suspension clear the pending duration snapshot together with the scheduled plan.
- Legacy orders and scheduled changes without a snapshot fall back to the plan's current interval for compatibility.

## No-refund billing policy and chargeback handling

- The LMS does not offer customer refund requests or operator-initiated refunds.
- Removed the Web/API endpoints and UI actions for Midtrans refund requests, manual-transfer refund confirmation, and external-refund confirmation.
- Removed the outbound Midtrans refund method from `MidtransService`; the application cannot initiate a refund through this service.
- Subscription cancellation remains cancellation at period end. It stops the next renewal; current paid access remains available through the existing period. No prorated refund or cash return is calculated.
- Late Midtrans payments are placed in manual review and do not automatically activate access. They are not automatically refunded.
- Verified Midtrans webhook notifications are still recorded. If the payment provider independently reports a confirmed refund/reversal or chargeback, the LMS updates the payment state to avoid treating reversed funds as a normal paid transaction. This is inbound gateway-state handling, not an LMS refund feature.
- Chargeback reconciliation is retained for SUPERADMIN:
  - `PARTIAL_CHARGEBACK_RECORDED`: records the gateway-reported partial amount, reason, and reference; does not automatically revoke access.
  - `CHARGEBACK_CONFIRMED`: requires the verified Midtrans state `chargeback`, marks payment/order/invoice as `CHARGEBACK`, and revokes the purchased access.
- Partial chargebacks do not currently prorate subscription time, course access, or entitlements. The case remains recorded for operational review.
- Chargeback reversal/dispute-won restoration is not automated. Access must not be restored from an unverified operator note; a verified reversal workflow is a separate future requirement.

## Verification status

- Automated unit/integration/concurrency/security tests remain paused by project decision and were not run.
- The Laravel Runtime Smoke Checks workflow previously failed at Composer package discovery because of the PHP parse error in signed video authorization. That source issue has been corrected; the workflow for the latest commit must complete successfully before the branch can be considered smoke-verified.
- A passing smoke workflow would still not replace payment sandbox tests, negative authorization tests, or concurrency tests.
- `main` was not modified.

## Payment and subscription state-consistency follow-up

Static follow-up review after adopting the no-refund policy found and corrected two regressions in the shared fulfillment path:

- Restored `PaymentFulfillmentService::markPaid()`. Both manual payment approval and verified Midtrans settlement depend on this method to atomically mark Payment, Order, and Invoice as PAID, write the payment event, and invoke the appropriate subscription/course fulfillment service.
- Updated the full chargeback reconciliation and verified inbound gateway reversal paths to call the renamed `markPaymentReversed()` method. This removes stale calls to the old refund-named handler that would otherwise fail at runtime.
- Kept gateway-reported full refund/reversal notifications as inbound external payment-state handling only. No customer-facing or operator-initiated refund action is exposed by the LMS.
- Kept late payments and chargeback notifications in REVIEW until their specific review workflow is completed. Partial chargeback recording does not automatically revoke access; confirmed full chargeback does.

Verification limitations:
- This was a static source review. No automated tests, live Midtrans sandbox callbacks, database transaction/race tests, or browser workflow tests were run.
- The latest commits had no associated push workflow run returned by GitHub at the time of review. Do not treat this audit as CI verification.
- Before production, run payment-state transition tests for duplicate callbacks, out-of-order callbacks, expired orders, manual proof submitted before expiry, full/partial chargeback, and subscription activation/cancellation races.



## Concurrency and LMS billing-scope follow-up

Date: 2026-12-20  
Branch: `monolit`

### Subscription suspension race — fixed

The `suspend()` operation previously updated a subscription directly, without a transaction or row locks. Activation and cancellation serialize operations using organization-first locking, so suspension did not follow the shared lock order and could race with payment activation or cancellation.

The service now:
- starts a database transaction;
- locks the organization row first;
- reloads and locks the target subscription row;
- clears scheduled plan-change fields and updates the status;
- returns the freshly loaded subscription.

This aligns suspension's lock order with activation and cancellation. Concurrency behavior still requires database-level race testing before production certification.

### API invoice history scope — fixed

The API invoice history query previously filtered by organization and requesting user but did not filter the related order type. It now includes only `ORGANIZATION_SUBSCRIPTION` orders, matching the Web billing history and the current LMS SaaS commercial model. Legacy non-subscription invoices remain in storage and are not deleted.

### Organization archival remains a Core policy dependency

Soft-deleting an organization currently makes it unavailable through normal Eloquent organization relations and active-organization context. It does not automatically cancel or suspend its subscription, and no restore/retention workflow exists. Billing must not invent those lifecycle semantics; Core/product policy must define archive, restore, retention, and subscription behavior first.

