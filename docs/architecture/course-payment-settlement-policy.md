# Course Commerce Exclusion Policy

Status: Corrected product decision
Branch: `monolit`

## Decision

The platform is an LMS SaaS, not a course marketplace. Organizations subscribe to use the LMS. All users are consumers of the platform's learning service.

Courses are learning content managed within an organization. They are not products sold to students or other organizations.

## Product rules

- No paid course checkout.
- No `COURSE_PURCHASE` order creation.
- No course-specific invoice or payment.
- No organization seller/beneficiary role.
- No organization bank-account configuration for course proceeds.
- No seller profile, seller verification, commission, revenue share, settlement, escrow, wallet, or payout.
- No payment-driven enrollment or payment-reversal-driven enrollment cancellation.
- Course enrollment follows LMS authorization and organization learning workflows.
- Organization subscription is the only commercial order type supported by Billing.

## Billing rules

Billing receives organization subscription payments only:
- Midtrans platform merchant account.
- Manual transfer to configured platform bank accounts.
- Platform SUPERADMIN reviews manual proof.
- Payment fulfillment activates or changes the organization subscription.

Billing must reject unsupported order types at both checkout and payment initialization.

## Historical compatibility

The database schema and historical records are not destructively changed by this correction. Legacy course price/currency columns, if present, are ignored by course management and hidden from course serialization. Historical course-payment records, if present, remain retained for audit/retention decisions but are not actionable through current LMS/Billing flows.

No automated migration should delete or rewrite historical course-payment data without a separate reviewed data-retention plan.

## Future scope

A course marketplace, if ever desired, is a separate product decision and must be designed independently. It is not part of the current LMS roadmap or Billing domain.

## Legacy transaction handling

Historical course-payment rows are retained. Current payment endpoints reject non-subscription orders. If a delayed gateway success notification arrives for a legacy course order, Billing records it in REVIEW with an audit event; it does not mark the order paid or grant course enrollment. Such records require separate operational handling outside the LMS course workflow. No database cleanup or destructive migration is performed here.
