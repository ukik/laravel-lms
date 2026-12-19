# Production Readiness Audit

Date: 2026-12-20  
Branch: `monolit`  
Baseline: `c09dd4e047d37e58a113ab14c9895b1b51947747`

## Executive assessment

The repository has a coherent modular-monolith structure and the inspected integration paths are internally consistent. The application is **not yet production-certified**. The remaining blockers are primarily operational, commercial, data-integrity, and runtime-verification work rather than a reason to redesign the module architecture.

This is a source-level audit of the current branch and the previously recorded module audits. It is not a complete line-by-line penetration test of every controller/model or a proof that every write path is safe.

No unit tests, localhost tests, live database diagnostics, browser tests, Midtrans sandbox transactions, or production payment transactions were run. Unit testing and localhost validation remain paused by project direction.

## Scope inspected

- Core organization provisioning, active-organization middleware, and provisioning event.
- ACL global and organization permission evaluators and HTTP middleware.
- Billing subscription middleware, entitlement resolver/catalog, plan administration, payment review/fulfillment, route composition, and Core provisioning listener.
- LMS course-purchase payment listeners and the previously audited course, assessment, quota, attachment, and video paths.
- Social Web MVP boundary and the previously audited friend/block/privacy workflows.
- Root route composition, Billing route files, middleware aliases, provider registration, Composer configuration, and CI smoke workflow.
- Existing architecture and audit documents for ACL, LMS, Social, Billing, subscriptions, database integrity, media storage, and business model.

## Module readiness matrix

| Module | Static result | Current boundary | Remaining release gate |
| --- | --- | --- | --- |
| Core | Structurally sound in inspected paths | Identity, organizations, membership, provisioning | Tenant integrity diagnostics, deletion/retention policy, lifecycle regression checks |
| ACL | Canonical scope-aware evaluator in inspected paths | Global and organization permissions | Negative authorization matrix, delegated-role and OWNER protection tests |
| Billing | Canonical ownership and atomic fulfillment in inspected paths | Plans, subscriptions, orders, invoices, payments, gateway, entitlements | Gateway/bank configuration, accounting policy, payment scenario verification, financial retention |
| LMS | Main Web/API paths and quota enforcement previously reviewed | Courses, learning, enrollment, academic workflows | Cross-tenant negative tests, alternate write-path review, academic workflow regression |
| Social | Independent Web-only MVP boundary retained | Profile discovery, friendship, block/privacy | Privacy/concurrency regression; API and feed features remain out of MVP scope |

## Findings confirmed during this audit

### 1. Module composition and dependency direction

- The application remains one Laravel deployment and one database, organized as a modular monolith.
- Root Web/API route files compose module route files; Billing routes are included from the application composition roots.
- Core organization provisioning emits a Core-owned event. Billing listens synchronously and provisions the permanent Free subscription inside the same database transaction.
- Billing payment fulfillment dispatches course paid/reversed events synchronously. LMS owns the course enrollment fulfillment/revocation behavior.
- Billing-owned source inspected for payment fulfillment does not directly invoke LMS purchase services.
- Subscription and feature middleware aliases point to Billing-owned middleware; organization context is provided by Core; permission checks are provided by ACL.
- Social remains Web-only for this MVP and does not inherit LMS subscription middleware.

No confirmed module-boundary regression was found in the inspected integration paths.

### 2. Authorization boundary

- Organization context resolution requires an ACTIVE organization and ACTIVE membership.
- Organization permission evaluation requires the canonical membership role ID, ORGANIZATION scope, matching organization ID, and an ORGANIZATION-scoped permission.
- Global permission evaluation requires GLOBAL scope and a registered global permission key; SUPERADMIN bypass applies only to registered global permission keys.
- Platform Billing Web/API controllers perform explicit SUPERADMIN checks. Their route groups also require authentication.
- Organization payment operations check organization ownership, payer/reviewer role, order type, payment state, and self-review restrictions in the inspected paths.

These are positive static findings, not a substitute for negative authorization tests. The most important tests still required are cross-organization ID substitution, inactive membership, wrong-scope role IDs, unregistered permission keys, self-review, and delegated role escalation.

### 3. Billing lifecycle and atomicity

- Payment/order/invoice state changes are protected by row locks in the fulfillment service.
- Subscription activation and LMS course-purchase fulfillment are invoked inside the payment transaction. A downstream exception should roll back the payment transition and domain fulfillment together.
- Manual proof submission stores the new proof first, commits payment metadata and event history, and only then removes the old proof.
- Late manual proof review is based on submission time relative to order expiry, not solely the operator's later review time.
- The current model remains prepaid/manual renewal; recurring automatic billing is not implemented.
- The application has no customer refund request or operator refund workflow, consistent with the no-refund product decision. Provider-originated reversal and chargeback states remain reconciliation events.

The atomic transaction design still needs real gateway retry, duplicate notification, manual re-review, and concurrent request verification before production.

### 4. Entitlement and quota model

- The supported entitlement catalog is centralized.
- Unknown feature/quota keys are rejected by plan and organization override administration.
- Entitlement resolution applies organization overrides over plan entitlements.
- Null/missing quota values mean unlimited within platform technical ceilings.
- The previously audited enforcement paths cover active members, courses, attachments, and owned videos across the principal Web/API controllers.
- The Free plan remains permanent, zero-cost, and non-expiring; paid plans remain positive-duration prepaid plans.
- Unlimited is a configurable plan option, not an exemption from platform technical ceilings.

Do not sell or advertise any entitlement until the corresponding write/read path is enforced and operationally monitored.

## Outstanding production blockers

### P0 — Must be resolved before enabling live commercial transactions

1. **Payment provider configuration**
   - Configure production Midtrans server key, signature key, merchant identity, production mode, and notification URL.
   - Verify the deployed callback URL and merchant identity against the production account.
   - Execute controlled sandbox scenarios for success, pending, deny, expire, duplicate notification, delayed success, invalid signature, amount mismatch, and chargeback/reversal.
   - Do not treat a green route-registration smoke check as gateway certification.

2. **Course payment collection and settlement policy**
   - Decide whether each organization is the merchant/recipient or whether the platform collects and later settles funds.
   - The current behavior is mixed: subscription manual transfers go to platform bank accounts, manual course transfers go to organization-configured bank accounts, while Midtrans uses one platform merchant configuration.
   - The repository does not implement submerchant onboarding, split payment, platform commission, organization payout, or settlement ledger.
   - Until the policy and supporting implementation are approved, do not market marketplace revenue sharing or automated instructor/organization payouts.

3. **Financial records and legal/accounting policy**
   - Current invoice records are operational billing records, not verified tax invoices.
   - Define seller identity, buyer identity, invoice numbering, tax treatment, legal retention, and who issues invoices for course transactions.
   - Organization force deletion can cascade into financial history under the current schema. Prohibit force deletion operationally or implement archival/restrictive retention controls before launch.

4. **Production payment operations**
   - Configure platform and organization bank accounts and verify account ownership.
   - Keep payment proof storage private; configure backup, restore, access control, and retention.
   - Define who reviews manual payments, escalation targets, and a reconciliation SLA.
   - Monitor failed callbacks, payments in REVIEW, late payments, chargebacks, and storage failures.

### P1 — Required before broad production rollout

1. **Tenant data integrity**
   - Existing schema review identified tables with an organization_id plus separate foreign keys to organization-owned parents. Ordinary foreign keys do not prove that the referenced parent belongs to the same organization.
   - Run the read-only diagnostics in `docs/architecture/tenant-consistency-diagnostics.sql` against a controlled copy of the actual target database.
   - Review and repair any inconsistent data before adding composite organization-aware unique keys/foreign keys.
   - Bookmark target exclusivity and Social pair/self constraints also need explicit database-level enforcement where supported.
   - No live database diagnostics or repairs were performed in this audit.

2. **Authorization and tenant isolation regression**
   - Add automated negative-path coverage for cross-organization identifiers across LMS, Billing, Core, ACL, and Social.
   - Cover role scope mismatch, inactive organization/member, permission scope mismatch, self-review, owner-role protection, and direct download/playback authorization.
   - Include concurrent membership, role assignment, payment initialization, proof submission, and payment notification cases.

3. **Storage reconciliation**
   - Storage usage is metadata-based; orphaned files and files written outside application flows may not be counted.
   - Database metadata deletion commits before physical file deletion, so a storage failure can leave an orphan.
   - Define and implement an orphan reconciliation/cleanup operation with dry-run reporting, age thresholds, and safe ownership checks before enabling destructive cleanup.
   - Verify production private-disk configuration and backup restoration.

4. **Subscription and customer support policy**
   - Publish manual renewal behavior accurately; do not imply automatic recurring billing.
   - Define customer-facing failed-payment, retry, late-payment, grace, support response, and evidence-retention policies.
   - Keep grace-period behavior distinct from paid access and Free fallback.

5. **Database engine compatibility**
   - Verify migrations against the exact production MySQL/MariaDB version, especially generated columns, nullable unique keys, `change()`, and foreign-key behavior.
   - Perform schema diff against a production-like database before release.

### P2 — Structural improvements after launch blockers

- Move remaining LMS policy/observer registration out of the central AppServiceProvider into module-owned providers incrementally.
- Reduce legacy `App\\Models` and LMS compatibility wrappers after downstream references are migrated; do not do a broad namespace refactor during release hardening.
- Replace the LMS-flavoured Core notification class name used by Social with a neutral Core notification contract when safe.
- Add operational orphan cleanup, payment monitoring dashboards, and reconciliation reporting.
- Keep Social API, feed, posts, comments, messaging, and moderation as separately scoped features; they are not implemented by the current Social MVP.

## Business model baseline to preserve

- Organization-based LMS SaaS with permanent Free access.
- Paid plans are prepaid and manually renewed; no automatic recurring billing.
- Paid course checkout is a one-time transaction.
- No refund request or operator refund workflow.
- Unlimited plan can be configured, but platform ceilings remain in force.
- No multi-vendor marketplace, split payment, commission, wallet, or payout system is currently implemented.
- IDR is the supported commercial currency for current payment rails.
- Social is an independent Web-only MVP, not an LMS feature bundle.

## CI and verification record

- Latest branch head at audit start: `c09dd4e047d37e58a113ab14c9895b1b51947747`.
- Laravel Runtime Smoke Checks workflow #1101 passed on that commit:
  https://github.com/ukik/laravel-lms/actions/runs/50538105620
- Passed workflow steps: Composer validation, dependency installation, PHP syntax check, Laravel route registration, Blade compilation, and database migration verification using the workflow's SQLite environment.
- This CI workflow does not execute the unit test suite, browser tests, MySQL/MariaDB production-engine verification, live database diagnostics, or payment-provider transactions.
- No unit tests, localhost tests, live database diagnostics, browser tests, Midtrans sandbox, or production payment tests were run for this audit.

## Final status

**Architecture baseline: coherent. Static integration review: no confirmed critical regression in the inspected paths. Production certification: not granted.**

The next release-hardening sequence should be:
1. Verify organization seller identity, beneficiary bank ownership, course seller terms, and invoice/tax responsibility.
2. Run tenant-consistency diagnostics on a controlled database copy and resolve findings.
3. Complete authorization, concurrency, and payment lifecycle regression tests.
4. Complete Midtrans sandbox and production configuration sign-off for platform subscription payments.
5. Complete private storage backup/restore and orphan-reconciliation procedures.

Keep `main` unchanged. Continue implementation on `monolit`.


## Course collection and settlement decision — implemented as launch guard

The launch model is now **organization-direct course payment by manual bank transfer**:

- The organization publishing a paid course is the direct seller/beneficiary.
- Course buyers transfer funds to an active bank account configured by that organization.
- An authorized organization OWNER/ADMIN reviews payment proof; Billing records the payment and LMS fulfills enrollment atomically.
- Platform organization subscriptions remain separate: Midtrans and platform bank transfers are received by the platform.
- New Midtrans initialization for course purchases is blocked in both Web and API. The Web checkout UI no longer offers Midtrans for a new course payment.
- A previously initialized Midtrans course transaction remains resumable so an in-flight buyer is not stranded. No new course transaction can be created through the current payment initialization endpoints.
- No platform collection, escrow, commission, revenue split, wallet, or payout is implemented or promised.

This is a conservative direct-sale model, not a marketplace. Before enabling commercial course sales, each organization still needs verified legal/seller identity, verified bank-account ownership, seller terms, tax/invoice responsibility, customer support and dispute procedures. Confirm applicable Indonesian legal and tax requirements with qualified local advisers; this source audit is not legal or tax certification.

A future platform-collection model must be a separately approved Billing capability. It requires merchant/recipient onboarding, settlement ledger and reconciliation, payout authorization, fee/tax rules, dispute handling, and an auditable organization balance. Do not simply re-enable course Midtrans checkout.
