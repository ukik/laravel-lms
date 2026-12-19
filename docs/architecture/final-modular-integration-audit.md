# Final Modular Integration Audit

Status: Static integration audit completed; runtime smoke checks passed  
Branch: `monolit`  
Audited commit: `ab3a8f71f6db94be4979c5abef6608da4f045539`  
Scope: Core, ACL, LMS, Social, route composition, middleware aliases, shared providers, and seeders.

## 1. Executive result

The current implementation is a single Laravel modular monolith. The four module route bundles are composed through the Laravel Web/API entry points. The inspected route and middleware structure preserves the intended boundaries:

- Core owns authentication, canonical user identity, organization lifecycle/context, and account-level notification delivery.
- ACL owns global and organization authorization evaluation, roles, permissions, and role assignment.
- LMS owns organization-scoped learning and billing workflows and applies organization plus subscription middleware.
- Social owns account-level friend, block, profile visibility, and privacy workflows. Its current MVP is Web-only by deliberate scope.

No confirmed cross-module route collision or dependency from Social into LMS was found in the inspected integration points. This is a static integration audit, not a complete runtime authorization or production certification.

## 2. Route composition

### Web

- `routes/web.php` is the Web composition root.
- Core public authentication routes are loaded from `web_core.php`.
- Authenticated Core routes and global ACL routes are loaded inside the root `auth` group.
- LMS routes are loaded inside the root `auth` group from `web_lms.php`.
- Social routes are loaded from `web_sosmed.php`; that file applies its own `auth` middleware.
- Social routes do not inherit active-organization or LMS subscription middleware.
- LMS routes apply `active.web.organization`; LMS feature workflows apply subscription access/feature middleware as declared.
- Organization ACL Web routes are loaded inside active organization context but before the LMS subscription-access group.

### API

- `routes/api.php` is the API composition root.
- Public Core authentication/health routes are loaded from `api_core.php`.
- Authenticated Core and global ACL routes are loaded inside `auth:sanctum`.
- Organization ACL routes are mounted under `/organization` with `active.organization`, but without `subscription.access`.
- LMS routes are loaded under the authenticated group. `api_lms.php` mounts organization workflows with both `active.organization` and `subscription.access`.
- Public Midtrans webhook and signed video/certificate verification routes remain outside the authenticated route group with their intended transport protections.

The repeated leaf paths such as `/roles`, `/members`, and `/notifications` occur in distinct route groups or transports. Static review did not establish a duplicate final HTTP method + URI after group prefixes are applied. Laravel route registration also passed in the recorded smoke workflow.

## 3. Middleware registration

`bootstrap/app.php` registers the following module middleware aliases:

- `active.organization` and `active.web.organization` -> Core organization context middleware.
- `organization.permission`, `organization.web.permission`, and `global.permission` -> ACL permission middleware.
- `subscription.access`, `subscription.feature`, `subscription.web.access`, and `subscription.web.feature` -> LMS subscription middleware.

The aliases point to module-owned middleware classes. No global active-organization or subscription middleware is applied to all routes. This preserves account-level Core and Social access when an organization is not selected.

## 4. Module dependency review

### Confirmed allowed integrations

- ACL uses Core user/organization identity and membership context.
- LMS uses Core identity/organization context and ACL authorization.
- Social uses the canonical Core User identity and Core notification delivery.
- Core route composition references LMS public certificate/payment/video endpoints where those public transports are owned by LMS; the root route file acts as the Laravel composition root.
- Organization membership endpoints are implemented by Core's OrganizationController, while role/permission administration is handled by ACL controllers.

### Remaining structural coupling / migration debt

- Some canonical shared models and compatibility wrappers remain under `App\\Models`. This is documented incremental migration state; Composer's `App\\` PSR-4 mapping already covers `app/Modules`.
- `AppServiceProvider` centrally registers LMS policies and activity observers against the existing model classes. This works as the application composition point, but it means provider registration is not yet fully owned by module-specific providers.
- Social currently calls Core's `LearningActivityNotification` class for friend events. The dependency direction is allowed (Social -> Core shared notification delivery), but the class name is LMS-flavoured. A future cleanup can introduce a neutral shared notification contract/class without changing Social behavior.
- Core organization provisioning still uses ACL compatibility models in the existing migration state. This should remain documented until the model ownership migration is completed.

These are known structural debts, not evidence that LMS and Social business logic are mixed.

## 5. ACL and LMS boundary

- Global ACL routes are authenticated and guarded by global permission middleware; they do not require an active organization or LMS subscription.
- Organization ACL routes require active organization context and organization permission checks; they do not require a paid LMS subscription.
- LMS organization routes require active organization context and subscription access.
- LMS feature middleware is applied only to feature-specific workflows.
- API and Web organization permission middleware use the shared ACL evaluator, rather than separate permission logic.

This preserves the distinction between platform authorization, tenant administration, and paid LMS feature access.

## 6. Social boundary

- Social routes are registered separately in `web_sosmed.php`.
- Social friend/profile/block/privacy routes require authentication and enforce Social domain ownership/privacy rules in the Social controller.
- They do not require active organization membership, organization ACL permissions, or LMS subscription state.
- No Social API route file is registered. This is intentional: the current Social MVP is Web-only.
- Social moderation permission keys/roles remain preparatory ACL capabilities; no feed/post/comment/messaging/moderation feature is claimed as implemented by this audit.

## 7. Seeder composition

`DatabaseSeeder` currently runs:

1. `PermissionSeeder`
2. `FreeSubscriptionPlanSeeder`
3. `UnlimitedSubscriptionPlanSeeder`
4. `DemoDataSeeder` in local/testing environments only
5. `OrganizationAclSeeder`

This ordering ensures global permission/role catalog and plan definitions exist before organization ACL reconciliation. Demo data remains environment-gated. No seeder-order change was required by this audit.

## 8. Verification

GitHub Actions run #992 completed successfully for the audited branch head. The workflow passed:

- Composer manifest validation
- dependency installation
- PHP syntax check
- Laravel route registration
- Blade template compilation
- database migration verification

Workflow: https://github.com/ukik/laravel-lms/actions/runs/50521539308

The workflow is a smoke check. It does not establish complete authorization correctness, browser behavior, payment gateway behavior, concurrency safety, or full API/Web parity.

## 9. Remaining verification gaps

- Unit tests remain paused as directed.
- No browser/authenticated role matrix or negative authorization suite was run.
- No production database, payment gateway, or multi-request concurrency test was run as part of this audit.
- Static route review and successful route registration do not replace a dedicated automated route collision assertion or full middleware/permission matrix.
- Remaining legacy model/provider coupling should be reduced incrementally, without a broad namespace refactor during this audit.

## 10. Conclusion

The inspected module integration is consistent with the modular-monolith decision: one Laravel application, one deployment, one database, and separate Core/ACL/LMS/Social responsibilities. The Social Web-only boundary and the ACL-vs-LMS subscription boundary are preserved.

The integration baseline is smoke-check green, but the application must not be described as fully production-certified until the deferred negative authorization, browser, and domain regression checks are completed.


## Billing renewal access correction

The LMS checkout façade and Billing subscription/payment endpoints must remain available to an authenticated user with active organization membership even when the organization's paid subscription has expired. The API checkout route is mounted under `active.organization` without `subscription.access`; Billing API organization routes use the same boundary. LMS learning routes remain protected by subscription access/feature middleware. This prevents a circular lockout where an expired organization cannot renew.


## 11. CORE–ACL–BILLING provisioning follow-up

Date: 2026-12-20  
Branch: `monolit`

### Built-in organization roles — centralized

The initial provisioning flow in Core previously duplicated the built-in organization role definitions also maintained by `OrganizationAclSeeder`. This created a drift risk between newly created organizations and existing organizations reconciled by the seeder.

The definitions now have one owner: `App\\Modules\\ACL\\Services\\OrganizationSystemRoleProvisioner`.

- Core calls the ACL provisioner when creating a new organization and assigns the returned OWNER role to the creator.
- `OrganizationAclSeeder` calls the same provisioner for existing organizations, including soft-deleted organizations.
- Built-in role permissions are reconciled consistently in both paths.
- Custom roles are not modified by the provisioner.
- Core no longer owns or embeds ACL permission lists.

This keeps the dependency direction Core -> ACL for organization setup, while ACL remains the sole owner of built-in organization role/permission provisioning.

### Provisioning and subscription transaction

The Core organization creation flow still dispatches `OrganizationProvisioned` inside its database transaction. Billing listens to that event and provisions the permanent Free subscription through `OrganizationSubscriptionProvisioner`, which uses an organization row lock. The event listener is registered by `BillingModuleServiceProvider`.

The Free subscription creation is therefore part of the organization creation transaction under the current synchronous event registration. A failed Free provisioning operation rolls back the organization creation rather than leaving an organization without its initial subscription.

### Entitlement enforcement

- Organization subscription access middleware resolves the current subscription through Billing's `OrganizationSubscriptionResolver`, including lazy expiry and Free fallback.
- Upload/member/course quota enforcement uses the shared Billing entitlement service and resolver through the legacy `App\\Services\\SubscriptionLimitService` adapter.
- LMS entitlement services/catalogs and middleware classes are compatibility wrappers delegating to Billing implementations; they do not define a second entitlement catalog.
- Feature middleware checks effective subscription access and feature entitlements. Web and API have separate response transports but share Billing's entitlement evaluator.

### Verification limits

This follow-up is based on static source inspection and the repository's smoke workflow. It does not replace multi-request concurrency tests, membership/role negative-path tests, or a full route-by-route Web/API entitlement matrix.
