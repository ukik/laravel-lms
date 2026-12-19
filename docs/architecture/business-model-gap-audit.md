# Business Model Gap Audit

Date: 2026-12-20
Branch: `monolit`
Scope: Static review of the business model, organization subscription checkout, paid-course checkout, payment methods, plan administration, and current payment fulfillment.

This is a source-level product/business audit. It does not represent live gateway, database, accounting, or legal verification.

## Executive result

The current product is best described as an **organization-based LMS SaaS with prepaid subscription periods and optional paid course transactions**. It is not yet an automatically renewing SaaS billing system and it is not a multi-vendor course marketplace.

The existing product foundation is coherent, but commercial launch still requires explicit decisions about course revenue settlement, renewal operations, commercial plan configuration, tax/invoice compliance, and support obligations.

## Confirmed current business behavior

### Organization subscriptions

- Organizations receive permanent Free access.
- Paid plans are configured by platform operators and are purchased by organization OWNER/ADMIN.
- Checkout snapshots the purchased billing interval in order metadata.
- Payment must be confirmed through the verified Midtrans flow or authorized manual bank-transfer approval.
- A paid period is extended or a scheduled plan change is applied after fulfillment.
- Cancellation stops renewal at period end; it does not immediately revoke paid access.
- Expired paid access falls back to Free. Suspended subscriptions remain blocked.
- The reviewed checkout flow creates a one-time order and payment. No recurring token, automatic charge, or automatic renewal schedule is present in the reviewed Midtrans service. Renewal should therefore be described as **manual/prepaid renewal**, not automatic recurring billing.
- Failed/expired payment handling is order-based. A commercial grace period and retry policy are not yet defined as a customer-facing billing policy.

### Paid courses

- A student with active organization subscription access may purchase a published public paid course.
- Course purchase is a one-time order. Enrollment is granted after verified payment or authorized manual approval.
- A repeated purchase is blocked when the student already has ACTIVE or COMPLETED enrollment.
- Course purchase does not create marketplace seller settlement, instructor wallet, commission, or payout records.

### Payment methods and settlement boundary

- Midtrans Snap uses one platform-level merchant configuration in `config/billing.php` and is reserved for platform organization-subscription payments.
- Manual subscription transfers use platform bank accounts.
- Manual paid-course transfers go directly to bank accounts configured by the beneficiary organization.
- New course orders are restricted to organization-direct manual transfer in both Web and API payment initialization. The Web UI offers only this method for new course orders.
- A previously initialized Midtrans course transaction may still be resumed to honor an existing customer payment attempt; no new course Midtrans transaction can be initialized.
- No submerchant, split-payment, platform commission, organization payout, or settlement ledger is implemented.

**Approved launch policy:** the organization that publishes a paid course is the direct seller/beneficiary and receives course-sale funds into its own configured bank account. The platform provides the LMS software and payment-proof workflow but does not collect, hold, split, or pay out course-sale proceeds. Platform subscription payments remain separate and are paid to the platform. Do not advertise automatic instructor/organization payouts, revenue sharing, or marketplace functionality.

## Findings and actions

### 1. Currency and amount mismatch — fixed

**Finding:** Plan and course checkout could create an order in a currency other than IDR, but both available payment methods are currently IDR-only. Midtrans also accepts whole-number IDR amounts only. Such an order could be created successfully but could not be paid.

**Change made:**
- Web and API checkout now reject orders unless currency is IDR and amount is a positive whole number.
- Web and API platform plan administration now accepts IDR only.

This keeps the current Indonesian MVP's commercial configuration aligned with its actual payment rails. Multi-currency pricing requires a deliberate gateway, FX, rounding, invoice, and accounting design; it must not be enabled merely by changing a currency field.

### 2. Renewal model must be communicated accurately — decision/documentation required

The current implementation supports period extension after a new paid order, but does not implement automatic recurring billing. Product UI, terms, and plan descriptions must not imply automatic card/bank debits.

Recommended current positioning: **prepaid subscription with manual renewal**. The customer purchases the next period when ready. Cancellation at period end prevents a future renewal commitment; the paid period remains available through its end.

### 3. Course revenue settlement policy — launch decision documented; operational guard added

The launch model is **organization-direct receipt by manual bank transfer**. The organization publishing the course is the seller/beneficiary and configures the bank account receiving payment. The organization reviews the proof and fulfills the course purchase through Billing's atomic payment workflow. Platform subscriptions remain platform-received and use the platform merchant/bank configuration.

New course Midtrans initialization is blocked in both Web and API controllers to prevent funds being collected into the platform merchant account without a settlement agreement. Existing already-initialized Midtrans course payments remain resumable to avoid breaking an in-flight customer transaction.

No submerchant onboarding, split payment, commission, payout, escrow, or settlement ledger is implied. If a future business decision requires platform collection or marketplace capabilities, implement them as a separate Billing settlement capability with merchant/legal onboarding, double-entry accounting/reconciliation, payout approval, dispute handling, and tax responsibilities before enabling the payment method.

### 4. Entitlement catalog needs a single supported-key registry — follow-up implementation

Plan and organization override interfaces accept syntactically valid feature/quota keys. The entitlement resolver can store and return these keys even when no middleware or write-path enforcement exists for them.

The documented hard-enforced quota list remains the source of truth for what can be sold as a hard limit. Next implementation step should centralize supported feature and quota keys (including whether each is enforced, informational, or reserved) and use that catalog in plan administration and organization overrides. Unknown keys should not be presented as active product capabilities. Do not market a quota merely because it can be saved in JSON.

### 5. Invoice and tax readiness — commercial/legal decision required

The current invoice is an application billing record with generated unique identifier, line totals, currency, issue time, due time, and paid state. It is not evidence of tax-compliant invoice numbering, tax calculation, required legal identity fields, or jurisdictional compliance.

Before launch, decide:
- Seller/merchant legal entity per transaction type.
- Required seller and buyer identity/address/tax fields.
- Tax-inclusive or tax-exclusive pricing and applicable tax calculation.
- Invoice numbering and retention requirements.
- Whether organization course invoices are issued by the organization or platform.

Do not label the current invoice PDF/record as a legally compliant tax invoice without that review.

### 6. Failed-payment and customer support policy — configuration/documentation required

The code has pending/expired/failed/review states and manual proof review, but a complete customer-facing dunning policy is not established. Define payment retry behavior, grace period (if any), support response targets, late-payment handling, and evidence retention. Keep any grace period distinct from paid access and from Free fallback.

### 7. No-refund policy — aligned baseline

The application does not expose customer refund requests or operator-initiated refund workflows. Cancellation is at period end and does not trigger a prorated refund. Provider-originated reversal notifications and chargeback records remain external transaction reconciliation, not a customer refund feature. Terms and checkout disclosures must state the policy clearly and be reviewed for applicable consumer law before launch.

## Recommended next sequence

1. Complete organization legal identity, course seller terms, bank-account verification, invoice/tax responsibilities, and support obligations for the organization-direct launch model.
2. Keep the supported entitlement-key catalog aligned with module enforcement whenever new features or quotas are introduced.
3. Define manual renewal, failed-payment, late-payment, and support policies in customer-facing language.
4. Define invoice/tax responsibilities for platform subscriptions and organization course sales.
5. Align plan configuration, checkout descriptions, billing UI, README, and commercial terms with those decisions.

## Verification limits

- No localhost or production database was accessed.
- No live Midtrans transactions or callbacks were run.
- Unit tests remain paused by project decision.
- No legal, tax, accounting, or payment-provider settlement certification is implied.
