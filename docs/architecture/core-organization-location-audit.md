# Core Organization and Location Architecture Audit

Status: Static code audit and migration design; no schema or runtime behavior changed.
Branch: `monolit`
Repository: `ukik/laravel-lms`
Audited baseline: `b55bdfaf847acfd071b1db3a71381a8091f05a46`

## 1. Executive finding

The accepted commercial rule is one operating education location = one platform license. The current application does not yet implement that rule.

Core currently models an Organization as the only tenant boundary. There is no Location model, location table, location membership, or active-location context. Billing provisions and resolves one subscription against an Organization. LMS data, quotas, and authorization are also predominantly Organization-scoped.

This is a structural migration, not a small Billing-only change. Adding a location selector or a `location_id` to the subscription table alone would leave learning data, quota calculations, and authorization scoped incorrectly.

## 2. Current implementation verified

### Core identity and tenancy

- `organizations` stores name, slug, email, phone, status, settings, timestamps, and soft deletes. It has no organization type or location relationship.
- `organization_user` stores the user-to-organization membership, organization role ID, legacy role label, status, and joined date.
- `Organization` exposes organization-wide members, roles, academic structure, courses, attendance, announcements, subscriptions, and orders.
- API active context is selected with `X-Organization-Id`. The middleware verifies active organization status and active membership.
- Web active context is stored in `active_organization_id`. The middleware verifies active organization status and active membership, then selects another active organization or redirects when the stored context is invalid.
- Organization provisioning creates the organization, provisions organization ACL system roles, attaches the owner membership, and dispatches `OrganizationProvisioned` in the transaction.
- There is no location provisioning workflow or location-level context.

### ACL

- Organization roles are owned by an organization and assigned through `organization_user.role_id`.
- Permission evaluation validates active organization membership and an organization-scoped canonical role.
- Existing ACL is therefore organization-scoped. It cannot independently express access to only one of several locations owned by the same organization.
- Do not silently reinterpret organization role membership as location membership. Organization governance and location operations are different scopes.

### Billing

- `organization_subscriptions` contains `organization_id`, plan, order, lifecycle timestamps/status, scheduled plan changes, and entitlement overrides.
- The resolver loads the latest subscription by `organization_id`, locks the organization row for lifecycle transitions, and creates a permanent Free subscription when paid access expires.
- Organization provisioning dispatches a Billing listener that provisions the Free subscription for that organization.
- Payment activation, cancellation, suspension, and renewal lock and resolve by organization ID.
- Orders store `organization_id` and the initiating `user_id`. Invoices and payments are attached to orders. There is no license/location identifier in the billing chain.
- Current subscription and quota semantics are organization-wide. They must remain documented as legacy/current behavior until migration is complete.

### LMS and data ownership

- Existing course, academic year, department, grade level, classroom, subject, teacher assignment, student enrollment, student guardian, course enrollment, attendance session, attachment, and video asset schemas use `organization_id` as their tenant/resource scope.
- The current quota service counts members, courses, attachments, videos, and storage by organization ID.
- Current LMS routes establish active organization context; ACL and subscription middleware also resolve against that organization.
- No location-specific data ownership or location-specific quota enforcement is present in the inspected baseline.

## 3. Architecture decision recommended

Keep Organization as the legal/customer/administrative owner and introduce Location as the operating education site.

```text
Platform
└── Organization
    ├── Organization members and governance
    ├── Shared organization settings and templates (where appropriate)
    ├── Location A
    │   └── One active platform license/subscription
    ├── Location B
    │   └── One active platform license/subscription
    └── Location C
        └── One active platform license/subscription
```

### Core Location entity

The initial Location entity should be deliberately small:

- `organization_id`: owning organization.
- `name`: operating site name.
- `slug`: unique within the owning organization.
- `code`: optional human-readable site code, unique within the organization when provided.
- `type`: optional operational classification only if needed (for example SCHOOL, CAMPUS, BRANCH, BIMBEL); do not use this as a second customer category.
- `status`: ACTIVE or INACTIVE.
- `address` and contact fields: nullable, basic location details.
- timestamps and soft deletes.

Organization customer category (PRIVATE, GOVERNMENT, INDIVIDUAL) belongs to Organization, not Location. Education segment (PAUD/TK, SD/MI, SMP/MTs, SMA/SMK, higher education, Bimbel, training, general) is a configurable package/classification concern and must not be conflated with legal organization type.

### Context and membership

- Keep organization membership as the foundation for organization ownership, billing administration, and governance.
- Add a separate location access assignment only when a user needs access to a subset of an organization's locations. Do not create duplicate user identities or duplicate organization memberships for every site.
- Introduce an explicit active-location context inside an already authorized active organization. API should require a location identifier and verify it belongs to the active organization and the user is authorized for it. Web should persist and revalidate the active location similarly to active organization.
- A user with organization-wide authority may be allowed to manage all locations through explicit permission; ordinary location operators should be restricted to assigned locations.
- Location context must never be trusted from a client without checking organization ownership, active status, and user access.

### LMS resource ownership

The target must distinguish organization-shared resources from location-operated resources.

- Operational records and resources whose usage is charged to a location license must have a canonical `location_id`, including courses/content where they are site-owned, learning groups/classrooms, enrollments, attendance, attachments, videos, and location-specific activity.
- Organization-wide templates or shared content may remain organization-owned, but sharing must be explicit and must not cause quota usage to be counted ambiguously across locations.
- Every location-owned record must satisfy the invariant that its `location_id` belongs to the same `organization_id`. Enforce this in services/queries and, where supported by the database design, with composite constraints.
- Avoid adding `location_id` indiscriminately to user identity, global ACL, or organization governance records.

## 4. Billing target

Use a stable location license/subscription ownership reference. The current organization subscription should be retained as legacy history during migration; do not rewrite or delete payment history.

Recommended target shape:

- A location has one current license/subscription lifecycle at a time, with historical subscription records retained.
- Each location subscription references `location_id` and its plan. Organization remains the customer/payer owner unless a separately approved franchisee payer model is introduced.
- A consolidated invoice/order may pay for multiple location licenses. Model the payer at order/invoice level and the licensed location at each order item or license line. Do not assume one order equals one location.
- Keep payment gateway transactions and reconciliation attached to the consolidated order/payment. Each paid line must activate only its referenced location license.
- Free is provisioned per eligible location and is permanent under the existing Free policy. Creating another location must not silently grant it the paid entitlements of a sibling location.
- Resolve feature and quota entitlements from the active location license. Organization-level overrides must not leak across locations.
- Platform technical ceilings remain separate from commercial location quotas.

A separate stable `licenses` table may be justified if product operations need a permanent license identity independent of renewal periods, transfer history, or subscription records. Do not introduce both `licenses` and `location_subscriptions` until those lifecycle requirements are specified. For the initial migration, a location-owned subscription history with a clear current-record resolver is the smaller design.

## 5. Backward-compatible migration sequence

Do not change existing tenant behavior in one release. Use additive, staged migrations:

1. **Core foundation:** add organization customer category and the locations table/model/relationships. Add one default/primary legacy location for each existing organization, with deterministic slug/code and no deletion of organization records.
2. **Data mapping:** add nullable `location_id` columns to location-owned LMS tables. Backfill every existing organization-owned record to that organization's legacy location. Validate parent-child consistency before making columns required.
3. **Context:** introduce active-location resolution nested under active organization. Keep old organization context during a compatibility period, resolving to the primary/legacy location only when the user has exactly one authorized location. Do not guess when multiple locations exist.
4. **Authorization:** add location access checks and explicit organization-wide versus location-scoped permissions. Preserve current organization ACL behavior until the new authorization path is complete.
5. **Billing schema:** add location ownership to new subscription/license records and location references to subscription order items. Preserve existing `organization_subscriptions`, orders, invoices, payments, and gateway references as historical records.
6. **Entitlement cutover:** move all quota counters and feature resolution to the active location. Keep platform ceilings separate. Ensure every upload/create path uses the same location-aware resolver.
7. **Provisioning:** new organization creation should create its first location and its permanent Free license in one transaction. New locations should receive their own license according to the configured plan/provisioning policy.
8. **API/Web/UI:** add organization location management, active-location selection, location-aware dashboards, and billing for one or multiple location licenses. Keep organization-level billing administration for consolidated payer visibility.
9. **Compatibility retirement:** only after usage and data reconciliation, stop resolving LMS access from legacy organization subscriptions. Retain legacy billing records for audit/history.

Each stage needs a rollback strategy. Do not drop legacy organization columns or tables in the initial migration.

## 6. Important migration hazards

- Existing organization-only records need a deterministic legacy-location mapping before location context is enforced.
- A location cannot be inferred from a user's organization membership when the organization owns multiple locations.
- Organization ACL roles do not currently encode location assignments.
- Existing quota values and overrides are organization-wide; copying them to every new location could multiply entitlements unexpectedly. Define the initial legacy-location entitlement conversion policy before cutover.
- Existing subscription payment history must remain traceable to the original organization and order even after location license activation is introduced.
- Consolidated payments require per-line activation idempotency; marking one order paid must not accidentally activate every location owned by the payer.
- Soft-deleted organizations and historical subscriptions require explicit retention/mapping rules.
- Current `orders.organization_id` and existing organization-scoped admin screens are not sufficient by themselves to represent multiple licensed locations in one consolidated invoice.

## 7. Audit conclusion and implementation boundary

The current Core model is organization-only; the current Billing lifecycle is organization-subscription-only; the current LMS quotas and operational records are organization-scoped. No Location implementation was found in the audited tree.

This audit does not change schema, route behavior, subscription resolution, or data. The next implementation should begin with the additive Core Location foundation and an explicit policy for legacy organizations, not with a direct Billing cutover. The exact customer-category values and the location-level membership/permission policy should be finalized before exposing organization/location creation APIs.

No unit tests, localhost database validation, or runtime migration tests were run. This is a static repository inspection and design audit only.
