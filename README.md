# Laravel LMS

Multi-organization **Universal Learning & Student Success Platform** backend built with Laravel 13. The product focuses on learning content, educational activities, competency development, learner portfolios, and pathways toward employment or further education—not complex school/university administration or a course marketplace.

Accepted business/product baseline: [Business Model and Product Module Blueprint](docs/architecture/business-model-and-module-blueprint.md). The target commercial rule is one operating education location = one license; the current organization-subscription implementation still requires a location-license migration audit.

## Project status

The repository contains the **LMS API and a session-based Blade Web MVP** for a school-focused LMS with a hybrid business model. Both interfaces use the same Laravel application, models, policies, services, organization boundaries, and core business rules; the Web interface has dedicated controllers, routes, and Blade views.

The Quasar + Vue 3 frontend remains a separate application and is not included in this repository. The Web interface in this repository uses Blade, Materialize CSS, and jQuery. Payment workflows support Midtrans Snap and manual bank transfer with authorized admin review.

The Laravel backend is organized as a **modular monolith**: Core, ACL, LMS, and Social Network run in the same application, deployment, and database. The REST API and Blade Web interface are transport interfaces of this same monolith; module route files are registered by the root Laravel route entry points. Module code is being migrated incrementally under `app/Modules`, with compatibility wrappers retained while older references are updated. The Social Network MVP currently exposes its account-level friend workflows through the Web interface; dedicated Social API endpoints remain a separate follow-up.

## Technology stack

- PHP 8.3+
- Laravel 13
- MySQL 8+
- Laravel Sanctum (API token authentication)
- Laravel session authentication for the Blade Web interface
- Blade, Materialize CSS, jQuery, and Tom Select for the Web UI
- Laravel Policies + organization-scoped permission middleware (RBAC/ACL)
- Private Laravel storage for protected attachments and own-video assets
- Quasar + Vue 3 frontend (separate repository/application; not included here)

Redis, queue workers, and Laravel Scheduler are not required for core subscription access or expiry enforcement in the current MVP.

## Implemented backend MVP

### Identity and multi-organization
- Registration, login, logout, current-user profile, password reset, and Sanctum tokens.
- A user can join multiple organizations with a different role in each organization.
- Active organization context through `X-Organization-Id`.
- Organization membership and tenant data are scoped to the selected organization.

### Organization roles, permissions, and ACL
- Built-in roles: OWNER, ADMIN, TEACHER, STUDENT, PARENT.
- Code-defined permission catalog with organization role CRUD and role-permission assignment.
- Organization permission middleware plus Laravel Policies for resource-level authorization.
- Teacher access is scoped to assigned teaching records, classrooms, subjects, and academic years.
- Parent access is restricted to children linked through active guardian relationships.
- System-role safeguards protect OWNER and ADMIN privileges.

### School administration
- Academic years and terms.
- Departments, grade levels, classrooms, and subjects.
- Teacher assignments.
- Student enrollments.
- Student-guardian relationships.

### Learning management
- Course and lesson management.
- Course discovery and enrollment through organization learning workflows; courses are not marketplace products.
- Course enrollment and lesson progress tracking.
- Assessments, questions, learner attempts, objective auto-grading, and manual grading.
- Assignments, text/file submissions, grading, and instructor feedback.
- Attendance sessions and attendance records.
- Announcements with audience/classroom targeting and read tracking.
- Parent views for linked students' attendance and learning summaries.
- Organization and student learning reports.

### Learning engagement
- One-like-per-user reactions on published lessons, course discussion threads, and discussion replies, with like/unlike controls in Blade and matching API endpoints.
- Course ratings (1–5 stars) and written reviews are available to students after completing at least one published lesson; each student has one editable review per course.
- Assigned course teachers and organization OWNER/ADMIN can respond to student reviews; average rating and review count appear in the public course catalog.
- Course discussions and Q&A for enrolled students, with replies from enrolled learners and assigned course teachers.
- Discussion threads can be associated with a published lesson; assigned teachers and organization OWNER/ADMIN can close/reopen, pin/unpin, hide/restore threads, and remove inappropriate replies. Hidden threads are excluded from learner views.
- Discussion moderation changes and reply removals are recorded in organization activity logs, including actor, timestamp, previous/new values, request IP, and description. The activity log page displays the before/after values.
- Authors can edit their own discussion question and replies while the thread is OPEN; edits are restricted to the author and recorded in the activity log.
- Enrolled students can report another user's question or reply with a reason and optional details. Duplicate OPEN reports for the same target by the same student are blocked.
- Assigned active course teachers and organization OWNER/ADMIN can review reports, set REVIEWED/RESOLVED/REJECTED status, and add a resolution note. Report submission and moderation decisions are audited.
- Database notifications are generated when a discussion receives a reply or a teacher responds to a course review. Students can view, read individually, or mark all notifications as read in Web and API inboxes; notification data is scoped to the active organization.
- Personal bookmarks for published courses and accessible published lessons.
- Interaction access hardening: bookmark listing is student-only, hidden discussions cannot receive likes, notification redirects stay within the application, and editing a review clears a stale teacher response. Report records also preserve the original reported content and prevent duplicate open reports at the database level.
- Students can add/remove course and lesson bookmarks independently of enrollment and learning progress.
- Bookmark data is scoped to the active organization and authenticated student; the Web UI provides a dedicated personal bookmark page.

### Learning content and credentials
- Private lesson attachments and submission attachments.
- Own-video upload/storage with short-lived signed playback URLs.
- Course completion certificates, PDF download, and public certificate verification.

### Subscription and billing foundation
- Organization subscription plans and subscription lifecycle.
- Renewal, cancellation at period end, and scheduled plan changes.
- Subscription quotas and feature entitlements.
- Checkout orders, invoices, and pending payment records.
- Idempotent platform subscription activation and payment fulfillment services.
- Midtrans Snap transaction creation, signed notification verification, and server-side transaction status checks.
- Manual bank transfer instructions, private proof upload, admin approval/rejection, and review audit trail.
- Payment reversal and chargeback reconciliation are treated as external transaction-state handling; the application does not offer a customer refund request or admin refund workflow.
- Pending orders do not grant access. Activation follows trusted Midtrans verification or authorized manual approval.

## Implemented Web MVP (Blade)

The Web application is implemented alongside the JSON API. It is not a separate frontend-only mock: Web controllers call the same application models/services and preserve the API's validation, authorization, subscription checks, and tenant boundaries. Web-specific routes and views provide session-based workflows.

### Authentication and organization access
- Session-based login and logout.
- Web registration, forgot-password, and password-reset flows.
- Active organization selection and organization-scoped navigation.
- Web middleware for organization membership, permissions, subscription access, and feature entitlements.
- Role-aware navigation and controller-side authorization; hiding a menu item is not used as a substitute for server-side permission checks.

### Role-based dashboards and access management
- Role-aware organization dashboard and learning summaries.
- Organization member listing and member addition.
- Member role assignment, custom role CRUD, and permission assignment.
- Platform-level SUPERADMIN payment review controls.

### Learning context and organization support (existing backend capabilities)

The repository contains some academic-context structures to support learning delivery. Their presence does not change the accepted product scope into a School Management System or University ERP.
- Academic years and terms, including current-year handling.
- Departments, grade levels, classrooms, and subjects.
- Teacher assignments, student enrollments, and student-guardian relationships.
- Organization-scoped listing, create, detail, edit, and delete workflows where applicable.

### Courses and learning content
- Course catalog and management: list, create, detail, edit/update, and delete.
- Teacher assignment, course publication, and learning enrollment management. Course pricing and course commerce are outside the product model.
- Lesson create/update/delete, publication controls, lesson resources, and video playback.
- Student learning catalog, organization-authorized enrollment, enrolled-course listing, lesson detail, and progress tracking.
- Parent views for linked children, including course progress and learning activity.

### Social network (Web)
- People discovery and profile preview, with friend request, accept/reject/cancel, friends list, unfriend, block/unblock, and privacy settings.
- Social links are available in role-based navigation for students, teachers, parents, organization managers, and platform administrators.
- Friend notifications are account-wide and remain accessible even when a user has not selected an active organization; the notification inbox also includes learning notifications for the active organization.

### Assessments and assignments
- Assessment authoring and settings, question create/update/delete, learner availability, attempts, automatic objective grading, manual grading, and results.
- Assignment authoring, learner text/file submissions, teacher review, grading, and feedback.
- Submission and assessment workflows enforce attempt, deadline, publication, and grading restrictions consistently with the API.

### Attendance, announcements, and reports
- Attendance session creation, classroom roster, attendance marking, and learner attendance history.
- Announcements with audience/classroom targeting, learner inbox, and read status.
- Organization overview, course, attendance, and student reports.
- Parent learning pages for linked children's attendance, course progress, assessment attempts, and assignment submissions.

### Activity logs, files, and certificates
- Organization-scoped activity log for CREATE, UPDATE, and DELETE events, with event, subject, actor, and date filters.
- Lesson resource and student submission attachment upload, scoped download, and authorized deletion.
- MP4/WebM video upload, lesson playback page, short-lived signed playback URL, and server-side playback authorization.
- Certificates issued for completed course enrollments, personal certificate listing, PDF download, and public verification.

### Billing and payments
- Organization subscription plan checkout.
- Order, invoice, and payment views; subscription cancellation and plan lifecycle actions.
- Midtrans Snap transaction creation and redirect. Payment fulfillment is performed only after trusted server-side notification/status verification; a browser redirect alone does not mark an order paid.
- Manual bank transfer settings with multiple bank accounts, transfer instructions, private proof upload, secure proof download, and payment review by authorized organization admins or platform SUPERADMIN.
- No customer-facing refund request or admin refund workflow. Gateway reversals, duplicate payments, and chargebacks are handled as transaction reconciliation records, not as a general refund feature.
- Subscription payment proof state changes and audit events are committed atomically; checkout snapshots the selected subscription plan.

### Web UI behavior and listing conventions
- Responsive Materialize CSS layouts, role-aware navigation, cards, tables, forms, and dialogs.
- jQuery is used for dependent form interactions and dynamic form rows where needed; Tom Select provides searchable relation selectors.
- Master listings generally use server-side pagination (25 rows per page); student learning lists use smaller page sizes where appropriate.
- DataTables filtering/sorting is page-local when combined with server pagination; it does not search every server-side page.
- Forms use CSRF protection and method spoofing for state-changing requests. Validation feedback restores applicable form state; browser file inputs cannot be repopulated after validation errors.

## Subscription lifecycle without Scheduler

The MVP deliberately uses on-demand time evaluation. No cron entry or Laravel Scheduler is required to enforce subscription access.

- Subscription access is determined from its status and period timestamps.
- Expired subscriptions are exposed as `effective_status=EXPIRED` when accessed; a scheduled database update is not required.
- A scheduled plan change is evaluated at its effective date.
- Pending orders and payments expose an effective expired state after `expires_at`.
- Unpaid invoices expose `effective_status=OVERDUE` after `due_at`.
- Billing remains accessible to eligible organization owners/admins after subscription expiry.
- The `subscriptions:process` Artisan command is optional and can be run manually for database reconciliation. It is not scheduled or required.
- Automated reminders, periodic cleanup, and background notifications are deferred.

## Quick start

Requirements: PHP 8.3+, Composer, and MySQL 8+.

```bash
git clone https://github.com/ukik/laravel-lms.git
cd laravel-lms
composer install
cp .env.example .env
php artisan key:generate
```

Configure database and mail settings in `.env`, then run:

```bash
php artisan migrate --seed
php artisan serve
```

The main database seeding flow creates the permission catalog and organization ACL defaults. Demo data is restricted to local/testing environments.

### Seeders

Run all seeders:

```bash
php artisan db:seed
```

Refresh the permission catalog and organization ACL separately:

```bash
php artisan db:seed --class=PermissionSeeder
php artisan db:seed --class=OrganizationAclSeeder
```

Demo data is intended only for local/testing. Do not enable demo seeding in production.

## API conventions

- Health check: `GET /api/health`
- Authentication: `POST /api/register`, `POST /api/login`, `POST /api/forgot-password`, `POST /api/reset-password`
- Protected endpoints use `Authorization: Bearer <sanctum-token>`.
- Organization-scoped endpoints use `X-Organization-Id: <organization-id>`.

See:
- [API Reference](docs/API.md)
- [Architecture](docs/ARCHITECTURE.md)
- [Roles, Permissions, Policies & ACL](docs/RBAC.md)
- [Development Roadmap](docs/ROADMAP.md)

## MVP limitations and next steps

- Live Midtrans merchant credentials, webhook registration, and production payment/chargeback reconciliation must be configured and verified before launch.
- Production subscription plans, prices, and quotas need business configuration. Current payment rails support whole-number IDR amounts only.
- Organization subscriptions are the only commercial product. Courses are internal learning content and enrollment is not payment-driven. See [Business Model Gap Audit](docs/architecture/business-model-gap-audit.md).
- Quasar + Vue 3 frontend is separate and is not included here; the Blade Web interface is included in this repository.
- Full local runtime validation of the Blade/API application (PHP lint, `php artisan route:list`, migrations/seeding, and browser/session/payment integration) remains outstanding before merge.
- Automated feature/security tests, concurrency tests, and CI remain outstanding.
- Email, push, and queued notifications are deferred; current learning notifications (including new discussion report alerts to active moderators) are persisted synchronously through Laravel's database notification channel. Scheduled cleanup and other periodic background jobs are also deferred.
- Discussion question/reply creation and course review create/update/delete/response actions are included in the organization activity log for both Web and API.
- Production deployment, monitoring, backup, and operational runbooks still need completion.

This repository should be treated as an implemented API + Blade Web MVP, not yet as a fully verified production release. Unit testing is intentionally deferred; do not interpret the implementation inventory as evidence that the full runtime or production payment flows have passed testing.


### CI smoke checks
- GitHub Actions workflow `.github/workflows/laravel-smoke.yml` validates the Composer manifest, installs dependencies on PHP 8.3, checks PHP syntax, boots Laravel route registration, and runs database migrations against in-memory SQLite.
- This workflow deliberately does not execute PHPUnit/unit tests; those remain paused pending a separate decision.
- A successful workflow run is required before treating these runtime checks as passed.


## Architecture

The accepted modular-monolith boundaries for Core, ACL, LMS, and Social Network are documented in [Module Boundaries](docs/architecture/module-boundaries.md). The business model, product lines, subscription rules, payment policy, and module responsibilities are summarized in [Business Model and Module Blueprint](docs/architecture/business-model-and-module-blueprint.md). Existing code is migrated incrementally to preserve current behavior.


## Subscription plans and entitlements

- Organizations start on a permanent, non-expiring Free plan; paid plans expire according to their billing interval and then fall back to Free without deleting organization data.
- Superadmins can configure plan features and quota definitions, plus per-organization entitlement overrides, through the Blade platform page and authenticated API. See [subscription entitlement architecture](docs/architecture/subscription-entitlements.md). Paid subscriptions currently use manual/prepaid renewal; automatic recurring charges are not implemented.
- Hard quota enforcement covers active members, courses, total organization storage, attachment size/count, video file size/count, and combined media-file count. Storage usage is calculated from attachment and owned-video file metadata.
- Paid-plan expiry, scheduled plan changes, and fallback to permanent Free are resolved lazily during requests; Laravel Scheduler/cron is not required.
- Run `php artisan db:seed --class=FreeSubscriptionPlanSeeder --force` when deploying to backfill organizations that do not yet have a subscription.
