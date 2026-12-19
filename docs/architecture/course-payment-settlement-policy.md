# Course Payment Collection and Settlement Policy

Status: Approved launch baseline  
Date: 2026-12-20  
Branch: `monolit`

## 1. Decision

The current launch model is **organization-direct course payment by manual bank transfer**.

The organization that publishes and sells a paid course is the direct seller and payment beneficiary. Course-sale funds are transferred by the learner directly to an active bank account configured by that organization.

The platform supplies the LMS software and the payment-proof workflow. The platform does not collect, hold, split, escrow, commission, or pay out course-sale proceeds.

## 2. Separate money flows

| Transaction | Seller / beneficiary | Accepted launch methods | Destination |
| --- | --- | --- | --- |
| Organization LMS subscription | Platform operator | Midtrans Snap or manual bank transfer | Platform merchant / platform bank account |
| Paid course purchase | Organization publishing the course | Manual bank transfer only | Organization-configured bank account |

These flows must remain separate in UI, API, invoices, reports, customer terms, and reconciliation.

## 3. Course payment lifecycle

1. LMS validates course availability, organization, learner eligibility, and course price.
2. Billing creates the order, invoice, and pending payment record.
3. Buyer selects manual transfer and receives the organization's active bank-account instructions.
4. Buyer transfers the exact invoice amount and uploads proof.
5. An authorized organization OWNER/ADMIN reviews the proof. The payer cannot review their own payment.
6. Billing records approval and paid state; LMS fulfills enrollment inside the same transaction.
7. Rejected proof remains unpaid and can be resubmitted while the order remains payable.
8. Payment proof and payment events remain private and accessible only to authorized parties.

A redirect, uploaded proof, or client-supplied status is not payment confirmation. Only authorized server-side manual approval completes this flow.

## 4. Midtrans restriction

Midtrans is configured with one platform merchant account. It is therefore used only for platform subscription transactions in the launch model.

New Midtrans course-payment initialization is rejected by both Web and API controllers. The Web billing screen offers manual transfer for new course purchases.

A course payment that already had a Midtrans transaction initialized before this policy was deployed can resume that existing transaction. This grandfathering avoids abandoning an in-flight customer payment. It does not permit creating a new Midtrans course transaction.

Do not remove this guard unless one of these is implemented and approved:
- organization-specific merchant accounts and verified merchant onboarding; or
- a platform-collection model with a formally approved settlement ledger, organization balance, payout process, fees, tax, disputes, and legal responsibilities.

## 5. Roles and responsibilities

### Platform operator
- Operates Billing and the LMS service.
- Receives and reconciles organization subscription payments.
- Does not receive course-sale proceeds under this launch model.
- Does not calculate course commissions or owe instructor payouts.

### Organization
- Is the seller/beneficiary of its paid courses.
- Maintains accurate seller identity and active bank-account details.
- Is responsible for course description, price, delivery, learner support, and direct receipt of course funds.
- Authorizes OWNER/ADMIN users to review course payment proofs.
- Maintains the records required for its own sales, tax, and accounting obligations.

### Learner
- Pays the exact invoice amount to the organization account shown at checkout.
- Submits truthful payment evidence and reference information.
- Receives course enrollment only after the organization approves the payment.

## 6. Refund, cancellation, and dispute policy

The platform's current product decision is no customer refund-request feature and no operator refund workflow. The policy must not be interpreted as overriding mandatory law or payment-provider rules.

- Course cancellation and any legally required remedy must be described in organization seller terms.
- The organization is the first-line contact for course delivery and course-sale disputes.
- External bank disputes and legally required reversals must be handled and recorded through the approved operational process.
- Platform subscription cancellations remain separate and apply at the end of the paid period.
- Do not expose an app refund workflow as part of this policy.

## 7. Invoices, tax, and seller identity

Current application invoice records are operational billing documents, not certified tax invoices.

Before commercial launch:
- verify the platform legal entity for subscription sales;
- require and verify organization seller identity and beneficiary bank-account ownership;
- define which entity issues the course invoice/receipt;
- define invoice numbering, seller/buyer fields, tax calculation, retention, and correction procedures;
- review Indonesian consumer, tax, payment, and electronic-commerce obligations with qualified local advisers.

No tax-compliance claim is made by this technical policy.

## 8. Explicitly out of scope

The launch does not include:
- platform collection of course-sale funds;
- split payments or submerchant routing;
- escrow or wallet balances;
- platform commission or revenue share;
- instructor/organization payout scheduling;
- marketplace seller onboarding;
- multi-currency course sales;
- automatic recurring subscription charges.

These require a separate product and technical decision.

## 9. Acceptance gates

Before live paid course sales:
- organization seller identity and bank details are verified;
- active recipient bank accounts are displayed accurately;
- course checkout clearly names the organization as recipient;
- proof storage is private and backed up;
- review permissions and payer self-review prevention are verified;
- duplicate submissions, concurrent reviews, and fulfillment failures are exercised in regression tests;
- invoice, terms, tax, support, and dispute responsibilities are approved;
- the Web and API behavior remains aligned.

No live payment or database verification is implied by this policy document.
