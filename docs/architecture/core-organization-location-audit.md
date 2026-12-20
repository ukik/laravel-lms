# Core Organization and Location Architecture Audit

Status: Core Location foundation, OWNER-managed location assignments, and Web/API active-location request context implemented. Location-aware LMS data ownership and location Billing are not yet implemented.
Branch: `monolit`
Repository: `ukik/laravel-lms`
Audited baseline: `b55bdfaf847acfd071b1db3a71381a8091f05a46`

## 1. Executive finding

The accepted commercial rule is one operating education location = one platform license. The current application did not implement that rule at the audited baseline.

Core originally modeled an Organization as the only tenant boundary. There was no Location model, location table, location membership, or active-location context. Billing provisions and resolves one subscription against an Organization. LMS data, quotas, and authorization are also predominantly Organization-scoped.

The first additive Core foundation is now present on `monolit`:

- `organizations.organization_type` stores PRIVATE, GOVERNMENT, or INDIVIDUAL.
- `locations` represents operating sites owned by an Organization.
- Existing organizations receive one primary legacy location during migration.
- New organizations receive one primary location during Core provisioning.
- Organization Web/API responses expose location data.
- Organization owners can create and update locations through Web/API.
- Location codes and slugs are unique within an organization, including soft-deleted location history.
- The primary location cannot be deactivated.
- A new `location_user` assignment table supports active/inactive access grants for existing organization members.
- Organization owners can assign and revoke location access. Organization owners retain organization-wide access; other members only see active locations explicitly assigned to them in the location list and organization detail page.
- Location management endpoints verify active organization membership and require the canonical OWNER organization role for mutations.

This is only the data foundation. It does not yet establish location-specific access, learning-data ownership, active-location context, or location-level licenses. The current Billing and LMS runtime remains organization-scoped.

## 2. Current implementation verified

### Core identity and tenancy

- `organizations` stores name, slug, organization type, email, phone, status, settings, timestamps, and soft deletes.
- `locations` stores organization ownership, name, organization-unique slug/code, status, primary flag, basic contact/address fields, timestamps, and soft deletes.
- The migration creates one primary location with slug/code MAIN for each existing organization, including soft-deleted organization rows.
- Organization provisioning creates the organization and its primary location in the same transaction, then provisions ACL roles and attaches the owner membership.
- API active organization is selected with `X-Organization-Id`; optional `X-Location-Id` selects a location. The middleware verifies active organization membership and resolves an active location accessible to the user. If `X-Location-Id` is omitted, the first accessible active location is selected, preferring the primary location.
- Web active organization is stored in `active_organization_id`; active location is stored in `active_location_id`. Both are revalidated on each request, and the selected location is exposed as the `activeLocation` request attribute.

### Organization customer category

- PRIVATE: private schools, foundations, education companies, and private education providers.
- GOVERNMENT: public schools and government education providers.
- INDIVIDUAL: individual Bimbel owner/operator, not an individual learner plan.
- Existing organizations remain nullable until their customer category is explicitly classified. New Web organization creation requires one of the three values; the API accepts the field optionally to preserve compatibility with existing API clients.

### ACL

- Organization roles are owned by an organization and assigned through `organization_user.role_id`.
- Permission evaluation validates active organization membership and an organization-scoped canonical role.
- Existing ACL is still organization-scoped. It cannot independently express access to only one of several locations owned by the same organization.
- Do not silently reinterpret organization role membership as location membership. Organization governance and location operations are different scopes.

### Billing

- `organization_subscriptions` contains `organization_id`, plan, order, lifecycle timestamps/status, scheduled plan changes, and entitlement overrides.
- The resolver loads the latest subscription by `organization_id`, locks the organization row for lifecycle transitions, and creates a permanent Free subscription when paid access expires.
- Organization provisioning still dispatches a Billing listener that provisions the legacy Free subscription for the organization.
- Payment activation, cancellation, suspension, and renewal lock and resolve by organization ID.
- Orders store `organization_id` and the initiating `user_id`. Invoices and payments are attached to orders. There is no license/location identifier in the billing chain.
- Current subscription and quota semantics remain organization-wide. The new Location table does not change this behavior.

### LMS and data ownership

- Existing course, academic year, department, grade level, classroom, subject, teacher assignment, student enrollment, student guardian, course enrollment, attendance session, attachment, and video asset schemas use `organization_id` as their tenant/resource scope.
- The current quota service counts members, courses, attachments, videos, and storage by organization ID.
- Current LMS routes establish active organization context; ACL and subscription middleware also resolve against that organization.
- Existing LMS records have not yet been assigned to locations.

## 3. Architecture decision

Keep Organization as the legal/customer/administrative owner and Location as the operating education site.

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

The current initial Location fields are:

- `organization_id`: owning organization.
- `name`: operating site name.
- `slug`: unique within the owning organization.
- `code`: optional human-readable site code, unique within the organization when provided.
- `status`: ACTIVE or INACTIVE.
- `is_primary`: marks the initial/primary operating location.
- `address`, `email`, and `phone`: nullable basic location details.
- timestamps and soft deletes.

A future operational classification may be added only if required (for example SCHOOL, CAMPUS, BRANCH, BIMBEL). It must not replace Organization customer category. Education segment (PAUD/TK, SD/MI, SMP/MTs, SMA/SMK, higher education, Bimbel, training, general) remains a configurable package/classification concern.

### Context and membership

- Keep organization membership as the foundation for organization ownership, billing administration, and governance.
- A separate `location_user` access assignment is now implemented for users who need access to a subset of an organization's locations. It does not create duplicate user identities or duplicate organization memberships.
- Current assignment management is OWNER-only. It is an initial coarse-grained access model, not yet a complete location permission catalog.
- Active-location request context is implemented inside an already authorized active organization. API accepts optional `X-Location-Id` and validates organization ownership, active status, and user access; omission resolves the first accessible active location (primary first). Web persists and revalidates the selected location in session.
- API location selection is available through `POST /api/organizations/{organization}/active-location` with `location_id`; because bearer-token API context is stateless, clients must send the returned location ID as `X-Location-Id` on subsequent requests.
- Web location selection is available through `POST /organizations/{organization}/locations/{location}/switch`; it updates both active organization and active location session values.
- Switching the Web active organization clears the previous active location. The Web middleware then selects the first accessible active location for the new organization.
- A user with organization-wide authority (currently OWNER) may access all active locations; ordinary organization members are restricted to active assignments.
- The active location is exposed as request attribute `activeLocation`. Existing LMS and Billing routes are not yet filtered or charged by this attribute.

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

1. **Core foundation — implemented:** add organization customer category and locations; create a primary legacy location for each existing organization; create a primary location for new organizations.
2. **Location management/access — initial implementation:** add location create/update, active/inactive status, and OWNER-managed member assignments for Web/API. Location listing is filtered to OWNER-wide access or active explicit assignments.
3. **Data mapping:** add nullable `location_id` columns to location-owned LMS tables. Backfill every existing organization-owned record to that organization's legacy location. Validate parent-child consistency before making columns required.
4. **Context:** introduce active-location resolution nested under active organization. Keep old organization context during a compatibility period, resolving to the primary/legacy location only when the user has exactly one authorized location. Do not guess when the user has multiple locations.
5. **Authorization:** add location access checks and explicit organization-wide versus location-scoped permissions. Preserve current organization ACL behavior until the new authorization path is complete.
6. **Billing schema:** add location ownership to new subscription/license records and location references to subscription order items. Preserve existing `organization_subscriptions`, orders, invoices, payments, and gateway references as historical records.
7. **Entitlement cutover:** move all quota counters and feature resolution to the active location. Keep platform ceilings separate. Ensure every upload/create path uses the same location-aware resolver.
8. **Provisioning:** new organization creation already creates its first location. New location creation must receive its own license according to the configured plan/provisioning policy; current organization Free provisioning is still legacy behavior.
9. **API/Web/UI:** add location management, active-location selection, location-aware dashboards, and billing for one or multiple location licenses. Keep organization-level billing administration for consolidated payer visibility.
10. **Compatibility retirement:** only after usage and data reconciliation, stop resolving LMS access from legacy organization subscriptions. Retain legacy billing records for audit/history.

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

## 7. Verification boundary

This work is based on static repository inspection and GitHub source edits. The migrations and application behavior have not been run against a database. No unit tests, localhost validation, or runtime migration tests were run. CI status must be checked against the latest branch commit.

## 8. Follow-up API access audit

A follow-up review found that the authenticated API organization index and show actions were eager-loading every active and inactive location for every active organization member. This did not match the location visibility rule already applied by the dedicated location index and the Web organization detail page.

The API response has now been corrected:

- Organization OWNER receives all active locations belonging to that organization.
- Other active organization members receive only active locations with an active `location_user` assignment for their user.
- Inactive locations are not exposed in these organization responses.
- The organization membership check remains required before the show response is built.
- The change is limited to response visibility; it does not yet establish active-location context or location-scoped LMS/Billing authorization.

This was a confirmed information-disclosure inconsistency in the API response, not evidence that a user could access another organization's records. The correction was committed on `monolit`.

## 9. Remaining audit boundary

The next required Core step is active-location context. API requests currently resolve only `X-Organization-Id`, and Web requests persist only `active_organization_id`. Location assignment is not yet enforced as a common request context for LMS resources. Until that work and the LMS/Billing data migration are complete, location assignments must not be described as full tenant isolation or location-license enforcement.

No unit tests, localhost tests, or database migrations were run for this follow-up. Runtime authorization and response regression tests remain outstanding.

## 10. Location assignment lifecycle hardening

A lifecycle gap was identified in organization membership removal and reactivation: a user's active `location_user` rows could remain active after the organization membership became INACTIVE. If the same user later rejoined the organization, those old location grants could become effective again without a fresh location assignment.

The lifecycle has been hardened:

- Deactivating an organization membership now deactivates all location assignments for that user within the organization in the same database transaction.
- Re-adding a previously inactive organization member also deactivates any legacy/stale location assignments before restoring the organization membership.
- Rejoining an organization therefore does not silently restore access to locations.
- A fresh explicit OWNER assignment is required to activate location access again.
- Existing location assignment rows are retained as history; they are not deleted.
- Explicit location assignment remains the intentional path that can reactivate an existing pivot row.

The change covers the authenticated API organization member removal and reactivation paths. Static inspection did not identify a separate Web member deactivation endpoint in the Core Web organization controller. Other direct writes to the organization membership pivot must continue to be audited so they cannot bypass this lifecycle service.

No unit tests, localhost tests, or database migration/runtime checks were run. CI was triggered by the code commits and must be checked before treating the change as verified.


## 11. Active Location Context implementation

Active-location context has now been implemented on branch `monolit`:

- Added `LocationContextService` as the shared resolver for locations accessible within an already-authorized organization.
- OWNER can resolve any active location owned by the active organization.
- Other organization members can resolve only active locations with an ACTIVE `location_user` assignment.
- API `SetActiveOrganization` resolves the optional `X-Location-Id` header and sets both `activeOrganization` and `activeLocation` request attributes. An invalid or inaccessible explicit location returns HTTP 403. When the header is omitted, the resolver chooses the first accessible active location, preferring the primary location.
- API selection endpoint: `POST /api/organizations/{organization}/active-location`, body `{ "location_id": 123 }`. API clients must retain the returned ID and send it as `X-Location-Id` on subsequent requests; the API does not persist active location state server-side.
- Web `SetActiveWebOrganization` validates `active_location_id` in session on every request, falls back to the first accessible active location, and sets `activeLocation` on the request.
- Web selection endpoint: `POST /organizations/{organization}/locations/{location}/switch`. It validates membership and location access, then persists both active organization and active location.
- Switching Web organizations or creating a new active organization clears the old location session value. If the selected organization has no accessible active location, the session location value is cleared and `activeLocation` is null.
- No migration was needed for this context layer.

**Important boundary:** the context is now available consistently, but existing LMS and Billing queries, ownership fields, quota counters, and subscription resolvers remain organization-scoped. This change does not yet enforce location-level LMS data isolation or one-license-per-location billing. Those require the separately planned data mapping and Billing migration.

No unit tests, localhost validation, or database runtime checks were run. Static source review only; check CI against the latest `monolit` commit.
