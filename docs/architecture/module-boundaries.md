# Architecture Decision: Modular Monolith Boundaries

Status: Accepted  
Scope: LMS, Social Network, ACL, and shared platform foundation  
Repository: `ukik/laravel-lms`

## 1. Decision

The application remains one Laravel deployment and one repository for now, but is structured as a **modular monolith**. LMS and Social Network are independent business modules. ACL is an independent authorization module. Core owns identity and platform-level capabilities shared by modules.

This is a structural boundary, not a requirement to split into microservices or separate databases.

## 2. Target module map

```text
app/
└── Modules/
    ├── Core/
    │   ├── Identity/
    │   ├── Authentication/
    │   ├── Organization/
    │   ├── Notifications/
    │   └── Shared/
    ├── ACL/
    │   ├── Models/
    │   ├── Contracts/
    │   ├── Services/
    │   ├── Middleware/
    │   └── Policies/
    ├── LMS/
    │   ├── Models/
    │   ├── Http/Controllers/
    │   ├── Services/
    │   ├── Policies/
    │   └── ...
    └── Social/
        ├── Models/
        ├── Http/Controllers/
        ├── Services/
        ├── Policies/
        └── ...

routes/
├── web.php                 # entry point: authentication and shared routes
├── web_acl.php
├── web_lms.php
├── web_sosmed.php
├── api.php                 # API entry point
├── api_acl.php
├── api_lms.php
└── api_sosmed.php

resources/views/
├── core/
├── acl/
├── lms/
└── social/
```

The target is incremental. Existing `App\\Models`, `App\\Http\\Controllers`, route files, and Blade paths are not moved in a single bulk operation. During migration, compatibility wrappers or existing namespaces may remain until all references are migrated and verified.

## 3. Ownership and boundaries

### Core

Owns the canonical user identity, authentication/session lifecycle, organization identity and membership context, and shared infrastructure such as account-wide notifications where appropriate.

- There is one canonical `users` identity; modules must not create duplicate user tables or independent login systems.
- Organization membership/context is a platform capability. LMS-specific classroom enrollment remains owned by LMS.
- Shared infrastructure must not absorb LMS or Social business rules.

### ACL

Owns role definitions, permission definitions, role-permission assignments, user-role assignments, authorization evaluation, and reusable middleware/policy integration.

The ACL implementation supports two explicit scopes: **GLOBAL** and **ORGANIZATION**. Organization roles (OWNER, ADMIN, TEACHER, STUDENT, PARENT) are assigned within one organization. Global roles (PLATFORM_ADMIN and SOCIAL_MODERATOR) are assigned directly to user accounts through the global role assignment relation. Permissions also carry a scope, preventing a role in one scope from receiving permissions from the other scope.

The `is_superadmin` platform flag is a root override for global permission checks only. It does not silently grant organization permissions. A role in one organization must never imply the same role in another organization, and organization roles must never imply global privileges.

ACL answers whether an actor may perform an action. The owning module remains responsible for the business rule and resource scope. For example, ACL may grant `course.update`, while LMS verifies that the course belongs to the active organization and that its domain constraints are satisfied.

ACL must not own courses, lessons, friendships, posts, or other module business entities.

### LMS

Owns academic structure, courses, lessons, enrollments, learning progress, assessments, assignments, attendance, learning discussions/reviews/bookmarks, certificates, LMS reports, and LMS billing workflows.

LMS may call ACL authorization contracts and Core identity/organization contracts. It must not depend on Social models or Social database tables.

### Social Network

Owns account-level discovery, profiles' social visibility settings, friendships, blocks, feed, posts, comments, reactions, sharing, and direct messaging as those capabilities are implemented.

Social access is account-based unless a future feature explicitly introduces a group/community scope. Social must not require an active LMS organization or classroom enrollment by default.

Social may reference the canonical Core user ID and shared notification delivery. It must not depend on LMS models, course enrollment, or LMS permission tables for its core friend/feed rules.

## 4. Dependency rules

Allowed dependency direction:

- LMS -> Core contracts and ACL contracts.
- Social -> Core contracts and ACL contracts.
- ACL -> Core identity/organization contracts.
- Core must not depend on LMS or Social.
- LMS and Social must not import each other's models, controllers, services, or migrations.

Cross-module communication should use narrow contracts, application services, or domain events where asynchronous/decoupled handling is useful. Do not introduce an event bus or abstraction solely for ceremony.

Shared notification delivery may be provided by Core, but each module owns its notification event types, payload meaning, authorization, and destination links.

## 5. Route separation

Target route files:

- `web.php`: authentication and truly shared account/platform entry points.
- `web_acl.php`: ACL administration.
- `web_lms.php`: all LMS browser workflows.
- `web_sosmed.php`: Social Network browser workflows.
- `api.php`: API entry point and public transport endpoints.
- `api_acl.php`, `api_lms.php`, `api_sosmed.php`: API module routes when the module exposes an API.

Route files must be registered exactly once in Laravel's routing bootstrap. Preserve existing route URIs, names, HTTP verbs, middleware order, throttles, signed URLs, and webhook behavior during extraction. Do not apply active-organization middleware globally: Social and account-level routes must remain usable without an active organization. LMS organization routes retain their organization and subscription middleware.

## 6. Data ownership

A single database is acceptable at this stage, but ownership must remain explicit:

- Core: users, organizations, organization membership, and shared account infrastructure.
- ACL: roles, permissions, and scoped assignments.
- LMS: academic, learning, assessment, payment, certificate, and learning-interaction tables.
- Social: friendship, block, social settings, post, comment, reaction, and messaging tables.

Foreign keys may reference canonical Core identities. A foreign key does not transfer ownership of the referenced entity. Avoid cross-module joins in controllers; expose only the minimum required data through module services or read contracts.

Existing migrations remain in Laravel's standard migration directory during the transition. Physical migration-folder separation is optional and must not compromise migration ordering or deployment safety.

## 7. Authorization principles

- Enforce authorization on the server; hiding navigation is not authorization.
- Deny by default for protected operations.
- Organization ACL middleware and evaluator require active membership, an organization-scoped role, and an organization-scoped permission. API and Web use the same organization evaluator.
- Global ACL uses the `global_role_user` assignment table, global-scoped roles and permissions, `GlobalPermissionService`, and the `global.permission` middleware alias. The `is_superadmin` flag bypasses global permission checks only.
- LMS management routes use organization ACL middleware (for example, course, lesson, assessment, attendance, and member/role management). Learner self-service routes remain protected by authentication plus LMS resource ownership/enrollment rules where appropriate; they must not be blocked by an administrator-only permission.
- Social friend, profile, block, and privacy routes are account-scoped. They use authentication and Social domain privacy/block/ownership rules, and intentionally do not require active-organization ACL middleware.
- Social moderation/admin routes that need role-based access must use global permissions such as `social.moderation.view` and `social.moderation.manage`. Do not reuse an organization role as a global Social permission. Existing Social account-level friend/profile/block/privacy rules remain independent.
- Resolve the active organization explicitly for LMS operations.
- Never use the active organization as an implicit scope for global Social relationships.
- Validate resource ownership and tenant boundaries in the owning module even after ACL grants an action.
- Block/privacy rules are Social domain rules, not generic ACL permissions.

## 8. Migration plan and acceptance gates

### Phase 0 — Baseline and inventory

Record current routes, route names, middleware, controllers, models, migrations, Blade paths, and cross-module references. Preserve the current branch and PR; do not merge as part of this architecture change.

### Phase 1 — Establish boundaries

Document module ownership and dependency rules. Introduce route entry files and module namespaces only where they can be registered without changing behavior. Keep existing route names and URLs.

### Phase 2 — Extract ACL

Identify current role/permission models, helpers, middleware, policies, and assignment tables. Move authorization behavior behind ACL contracts without changing existing role semantics or permission keys. Verify both platform and organization scopes.

### Phase 3 — Extract Social

Move friend/profile/settings and subsequent feed/post/comment/reaction/chat behavior behind Social namespaces and route files. Keep account-level behavior independent of active organization. Preserve notification compatibility.

### Phase 4 — Extract LMS

Move LMS controllers, models, services, views, and routes behind LMS namespaces. Preserve API/Web parity, billing/webhook behavior, signed media routes, tenant boundaries, and all existing route names.

### Phase 5 — Verification and cleanup

For each extraction, verify Composer autoloading, Laravel route registration, middleware order, migrations, policies, view resolution, notification delivery, and representative role/resource flows. Remove compatibility wrappers only after all references are migrated.

**No phase is considered complete based only on file placement or static documentation.** Runtime checks must pass before removing the old implementation. Unit tests remain paused unless explicitly resumed by the project owner.

## 9. Non-goals

- No microservices, separate deployments, or separate databases now.
- No duplicate user/authentication systems.
- No wholesale file move without dependency inventory.
- No change to existing business behavior merely to fit a folder structure.
- No merge of PR #4 without explicit approval.

## 10. Current implementation note

The current branch still has a conventional Laravel layout (for example, `App\\Http\\Controllers\\Web`, `App\\Models`, and a combined `routes/web.php`). The Social friend routes are currently registered in the authenticated section of that combined file. This document records the accepted target architecture; it does not claim that the extraction has already been completed.

## 11. API and Web are delivery interfaces of the same modules

The REST API is part of the same Laravel modular monolith. It is not a separate application or a second implementation of business logic.

Each module may expose one or both delivery interfaces:

- Web controllers/routes: session-authenticated browser workflows and Blade views.
- API controllers/routes: Sanctum-authenticated JSON workflows.

Both interfaces must call the same owning module's application services/domain behavior and enforce the same business invariants, resource ownership, tenant boundaries, and permission decisions. Transport-specific concerns (HTTP response shape, session redirects, JSON serialization, upload transport) may differ at the controller boundary.

Target route entry points:

- `routes/web.php`, `routes/web_acl.php`, `routes/web_lms.php`, `routes/web_sosmed.php`
- `routes/api.php`, `routes/api_acl.php`, `routes/api_lms.php`, `routes/api_sosmed.php`

The root `web.php` and `api.php` remain Laravel entry points and register their module route files exactly once. API module routes retain their API middleware stack and Sanctum authentication where required; Web routes retain session middleware. Public webhooks, signed media URLs, health checks, and public certificate verification retain their appropriate public/signed transport behavior.

A module is not considered API/Web complete merely because both route files exist. The API and Web interfaces must expose the intended MVP workflows with equivalent domain rules. API-only or Web-only capabilities must be explicitly documented as deliberate scope decisions.

## 12. Migration progress

- [x] Record the accepted modular-monolith architecture and module ownership.
- [x] Extract account-level Social Network Web routes into `routes/web_sosmed.php`; the existing `routes/web.php` registers that file once.
- [x] Extract Core authentication and notification routes into dedicated Web/API route files.
- [x] Move Web/API authentication controllers into `App\\Modules\\Core` and relocate authentication views to `resources/views/core/auth`.
- [x] Move the account-wide Web notification controller and inbox view into `App\\Modules\\Core` / `resources/views/core/notifications`.
- [x] Move the shared database notification implementation into `App\\Modules\\Core\\Notifications`, retaining the legacy notification class as a compatibility wrapper.
- [x] Move Web/API organization controllers and organization views into Core; organization creation, membership context, and switching remain in the same application.
- [x] Move API/Web active-organization context middleware into Core and subscription/feature middleware into LMS; Laravel aliases now point to module classes.
- [x] Move ACL role/permission model implementations into `App\\Modules\\ACL\\Models`, retaining `App\\Models` compatibility wrappers for existing relations and seeders.
- [x] Extract ACL Web and API routes while preserving existing middleware and permission semantics.
- [x] Extract LMS Web and API route bundles; the active-organization and subscription middleware wrappers remain intact.
- [x] Move the Social friend controller, friendship/settings models, and five friend views into `App\\Modules\\Social` / `resources/views/social`; routes now target the module controller.
- [x] Move ACL permission middleware and Web/API role-management controllers into `App\\Modules\\ACL`; move the corresponding member/role views into `resources/views/acl`.
- [x] Move LMS course, academic year/term, lesson, and student-learning Web/API controllers into `App\\Modules\\LMS\\Http\\Controllers`.
- [x] Move LMS Course/Lesson, Assessment/Question/Attempt/Answer, Assignment/Submission, CourseEnrollment, LessonProgress, Announcement/Read, AttendanceSession/Record, AcademicYear/Term, Classroom, Department, GradeLevel, Subject, TeacherAssignment, StudentEnrollment, StudentGuardian, ActivityLog, Attachment, Certificate, VideoAsset, Bookmark, ContentReaction, CourseDiscussion/Reply/Report, CourseReview, Invoice, Order/Item, OrganizationSubscription, Payment/Event, and SubscriptionPlan model implementations into `App\\Modules\\LMS\\Models`, retaining `App\\Models` compatibility wrappers for existing relations and seeders.
- [ ] Move remaining LMS controllers, models, services, and views into the LMS module namespace/path.
- [ ] Align Composer autoloading, providers, policies, view namespaces, and module migrations.
- [ ] Run authorization, API/Web parity, browser, and regression verification before deleting compatibility code.
- [x] GitHub Actions smoke checks passed on the current branch head: Composer manifest, PHP syntax, Laravel route registration (329 routes), Blade view compilation, and database migrations. Unit tests and browser/auth integration tests remain intentionally unrun.

Route entry points now delegate to dedicated Core, ACL, LMS, and Social route files. Existing middleware wrappers remain at the same boundaries: `auth`, `auth:sanctum`, active organization, subscription access, and permission checks. All 13 friend/profile/block/settings routes retain their URI, HTTP verb, route name, throttle, and authenticated-only/no-active-organization behavior. Social friend workflows, ACL authorization entry points, Core authentication, and account-wide Web notifications now live under their module namespaces and view paths. ACL Role/Permission implementations are module-owned, with legacy model wrappers retained for compatibility. All existing LMS Web/API route handlers now target controllers under the LMS module namespace. Course/Lesson model implementations have also moved with compatibility wrappers. LMS model implementations now live in the LMS module with compatibility wrappers in `App\\Models`; the canonical Core `User` and `Organization` models remain legacy shared models. LMS Blade views now live under `resources/views/lms`. Four billing services are module-owned with compatibility wrappers; `SubscriptionLimitService` remains shared because both organization onboarding and LMS course limits use it. Core User/Organization identity models remain shared legacy models with cross-module relations that require a dedicated compatibility plan. Some Core organization creation workflows still use ACL compatibility models during this transition. Composer's existing `App\\` PSR-4 mapping already resolves `app/Modules`, so no duplicate autoload mapping is needed. No claim is made that the application has completed the modular extraction.


## Current implementation note (December 2026)

- The active implementation branch is `monolit`.
- The repository currently uses one Laravel application, one deployment, and one database. API and Blade Web are transport interfaces over the same module-owned data and business rules.
- The Social module is currently a Web-only MVP. A separate `api_sosmed.php` route file is not part of the current implementation; Social API work remains deferred.
- Some shared identity and organization models remain under the legacy `App\\Models` namespace during incremental migration. Their current location is a compatibility state, not a reason to duplicate them inside each module.
- LMS and Social remain separate business modules. Social friendships, blocks, and privacy settings are account-scoped and do not depend on LMS organization membership.


## 13. ACL integration status (December 2026)

- [x] API and Web organization permission middleware delegate to the same OrganizationPermissionService in the ACL module.
- [x] User::hasOrganizationPermission() delegates to that service, so UI capability checks and route enforcement share the same membership/role/permission lookup.
- [x] The evaluator verifies active membership, the role assigned to that membership, and that the role belongs to the requested organization before checking the permission.
- [x] LMS organization-management routes use ACL middleware; learner self-service routes retain their own authentication and resource-ownership rules.
- [x] Social account routes remain independent of organization ACL and enforce account-level privacy/block rules in the Social module.
- [x] Add explicit GLOBAL and ORGANIZATION scopes to roles and permissions, preserving existing organization rows as ORGANIZATION.
- [x] Add global role assignments through `global_role_user`, guarded by `GlobalRoleAssignmentService`, plus `GlobalPermissionService` and `global.permission` middleware.
- [x] Seed PLATFORM_ADMIN and SOCIAL_MODERATOR system roles with platform/social permission sets; organization role seeding only receives organization permissions.
- [x] Add dedicated Global ACL Web administration and authenticated API endpoints for global role CRUD, global permission visibility, paginated user lookup, and role assignment/revocation.
- [x] Restrict role and permission writes to their explicit scope; protect system global roles from custom-role CRUD and restrict system-role assignment/revocation to SUPERADMIN.
- [x] Render platform navigation for users holding platform dashboard/ACL permissions, not only the legacy SUPERADMIN flag.
- [x] Keep global permissions code-defined and read-only in administration UI; role assignment is the configurable layer.
- [x] Verify all new routes, controllers, Blade views, and existing ACL migrations in Laravel runtime smoke checks (PHP syntax, route registration, Blade compilation, migrations passed on GitHub Actions run #763).


## 14. Global ACL administration implementation

Global ACL administration is exposed independently of active organization context:

- Web: `/platform/access` (route name `web.acl.global`).
- API: `/api/admin/acl/roles` and related `/users` and `/assignments` endpoints, behind Sanctum authentication and global permission middleware.
- Global role CRUD accepts only GLOBAL permissions and roles with a null organization_id.
- Global role assignments use GlobalRoleAssignmentService; system roles remain protected and can only be assigned/revoked by SUPERADMIN.
- The administration UI supports custom global role creation, permission assignment, user lookup by name/email, and assignment/revocation.
- Delegated global role managers can only grant permissions they already possess, preventing self-escalation through custom role creation, editing, or assignment.
- Permission definitions remain code/seeder-managed. The UI intentionally does not allow arbitrary permission creation because permission keys must correspond to server-enforced capabilities.
- Platform navigation is shown to SUPERADMIN and users with platform dashboard/ACL access.

Organization Web and API role update semantics are aligned: omitted fields are retained, while a submitted permissions array replaces the role's permission set. Web forms use an explicit marker to distinguish an intentionally empty permission selection from an omitted field.

## 14. Accepted product scope and target module ownership

The accepted product baseline is documented in [Business Model and Product Module Blueprint](business-model-and-module-blueprint.md). The product is a Universal Learning & Student Success Platform focused on learning content, educational activities, competencies, learner portfolios, and career/further-education pathways. It is not a complex school/university administration suite.

The following target ownership supplements the earlier module map:

- **Core:** owns Organization and Location as distinct concepts, organization type (PRIVATE, GOVERNMENT, INDIVIDUAL), location ownership, and active location context. An individual-owned Bimbel is a valid customer.
- **Billing:** owns one license per operating education location, plan/segment catalog, subscription/payment lifecycle, and per-license entitlements. Consolidated payment by a franchisor or central organization must not collapse the identity or quota boundary of each location. The current organization-subscription implementation is a migration baseline, not proof that location licensing is already implemented.
- **LMS:** owns learning content and educational activities, assessments, simple attendance, certificates, progress, and learning reports. Academic context may exist only to support learning delivery; complex registrar/faculty/department administration is out of scope.
- **Social:** supports education community and interaction, without course marketplace or creator monetization assumptions.
- **Gamification (target module):** owns validated activity event intake, reward rules, XP/Points engines, immutable ledgers, reversals, Levels, Achievements, optional leaderboards, anti-abuse, and audit trail. LMS/Social/Attendance/Assessment publish source events; they never write balances directly.
- **Student Development (target module):** owns competency frameworks, learner portfolio, and career/further-education pathways, integrating through explicit contracts with LMS and Gamification.
- **Optional future modules:** Organization Finance and Franchise Management. Neither is required for a single-location Bimbel or school to use the core platform.

Plans may be segmented for PAUD/TK, SD/MI, SMP/MTs, SMA/MA/SMK, higher education, Bimbel/course/training, and general/multi-level providers. This is catalog configuration over shared modules, not a separate codebase per segment. Plans are general for all roles within a licensed location; quotas may distinguish students, teachers, parents/guardians, and administrators.

These are accepted product/architecture decisions. They do not mark the target modules or location-license migration as implemented.
