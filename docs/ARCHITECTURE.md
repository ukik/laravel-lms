# Architecture

## Application shape

- Laravel 13 REST API.
- PHP 8.3+.
- Quasar + Vue 3 frontend is maintained separately.
- One shared MySQL database with organization-scoped business records.
- Laravel Sanctum for API token authentication.
- Organization permission middleware and Laravel Policies for authorization.
- Private storage for protected attachments and own-video assets.
- Redis and queue workers are optional future infrastructure, not MVP requirements.

## Multi-organization model

A user can belong to multiple organizations. Membership-specific roles and status are stored in `organization_user`, not on the global user record.

Every organization-owned query must be scoped by the authenticated user's active organization and authorized membership. The client selects organization context with `X-Organization-Id`; middleware verifies active membership. Never trust a client-supplied organization ID without checking membership and permission.

## Identity, roles, and ACL

Built-in organization roles:

- OWNER — organization owner and highest organization-level authority.
- ADMIN — organization administrator.
- TEACHER — teaching operations within assigned classrooms, subjects, and academic years.
- STUDENT — learner's own enrollments, progress, attempts, submissions, attendance, and certificates.
- PARENT — access to children linked by active guardian relationships.

Permission definitions are code-controlled and seeded. Organization ACL manages custom roles and permission mappings; it does not create arbitrary permission keys at runtime.

Authorization uses:
1. Sanctum authentication.
2. Active organization membership middleware.
3. Organization permission middleware for module-level permission checks.
4. Laravel Policies for resource-level and assignment/tenant boundaries.
5. Controller-level self/relationship scoping for student and parent operations.

OWNER and ADMIN manage organization-wide school data. Teacher access is limited to assigned teaching resources. Parent endpoints require both the PARENT role and an active guardian relationship.

## School operations

- Academic years and terms, departments, grade levels, classrooms, subjects, teacher assignments, student enrollments, and guardians are organization-scoped.
- Attendance sessions belong to a classroom and date. Attendance records are validated against students actively enrolled in the applicable classroom/academic year.
- Announcements support audience targeting, optional classroom targeting, publication windows, and per-user read tracking.
- Guardian announcement visibility and parent reports are limited to classrooms in which linked students are actively enrolled.

## Learning domain

- Organization-owned courses and ordered lessons.
- Courses can be linked to a teacher assignment that defines classroom, subject, and academic-year/term scope.
- Free-course enrollment is available to eligible active STUDENT members.
- Lesson progress stores playback position and completion state.
- Assessments belong to courses and organizations; attempts and answers are scoped to enrolled learners.
- Objective question types (single choice, multiple choice, true/false) are auto-graded. Short-answer and essay responses require manual grading.
- Assignments support text submissions, private file attachments, due dates, scores, and instructor feedback.
- Reports provide organization and student learning/attendance summaries.

## Content, files, and video

- Protected lesson and submission attachments use private storage and authorization checks.
- Own-video binaries are stored on a private disk; lessons reference video assets.
- Playback is delivered through short-lived signed URLs and re-checks current authorization.
- Do not expose private source URLs or provider secrets to clients.
- Certificates are issued after course completion, downloadable as PDF, and publicly verifiable through a verification code.

## Billing and subscriptions

- Subscription plans are global catalog records; an organization subscription is scoped to one organization.
- Orders and invoice line items preserve a price/name snapshot at checkout.
- Course purchase and organization subscription checkout create PENDING orders, invoices, and payment records.
- A pending order never grants course access or activates an organization subscription.
- Paid course fulfillment and organization subscription activation services are idempotent and must only be called after a trusted payment integration has verified payment.
- Midtrans Snap is the MVP automatic payment gateway. Snap token creation and status verification run server-side; webhook signatures use the Midtrans Signature Secret Key and are cross-checked against the Midtrans Get Status API.
- Manual bank transfer supports private proof upload and explicit reviewer approval/rejection.
- Platform SUPERADMIN reviews organization subscription payments; organization OWNER/ADMIN review paid-course payments in their own organization.
- Both payment methods share the same idempotent fulfillment services. Proof upload and client-side payment redirects never grant entitlements.
- Payment review and refund actions are recorded in a payment event audit trail.
- Midtrans full refunds are requested through the server API for supported channels and finalized after a verified refund notification; unsupported channels require dashboard refund and webhook confirmation; manual refunds require an explicit reviewer confirmation and reference.
- A refunded course purchase revokes its course enrollment. A refunded subscription is marked expired; platform support must review any remaining paid period before restoring access; partial refunds and chargebacks require manual reconciliation.
- Bank account instructions are configurable through platform environment configuration or organization billing settings.

### Scheduler-free MVP lifecycle

Core subscription enforcement does not require Laravel Scheduler, cron, Redis, or a queue worker.

- Subscription access is evaluated from stored status, `starts_at`, `ends_at`, and any paid scheduled plan change at request time.
- Expired subscriptions expose `effective_status=EXPIRED` without requiring a scheduled database update.
- Scheduled plan changes are evaluated at `change_effective_at`; the effective period end is calculated on demand.
- Pending orders and payments expose `effective_status=EXPIRED` after `expires_at`.
- Unpaid invoices expose `effective_status=OVERDUE` after `due_at`.
- Billing endpoints remain accessible to eligible OWNER/ADMIN members after subscription expiry, while other organization operations require active subscription access.
- Paid-course checkout requires an active organization subscription.
- `subscriptions:process` is an optional manual reconciliation command; it is not scheduled or required for normal access enforcement.
- Periodic cleanup, automated reminders, and other non-critical background work are deferred.

## Shared-hosting deployment baseline

The MVP can run on a conventional PHP shared host that satisfies the PHP/Laravel and database requirements. Core request/response features do not depend on a permanently running worker or cron job.

Production deployment still needs environment configuration, secure document root pointing to Laravel's `public` directory, writable `storage` and `bootstrap/cache`, database migration, HTTPS, backups, and operational monitoring. Large video storage/bandwidth capacity must be evaluated separately for the chosen host.

## API

- Prefix: `/api`
- Health: `GET /api/health`
- Current authenticated user: `GET /api/me`
- Organization context: `X-Organization-Id: <organization-id>`

See [API Reference](API.md) and [RBAC documentation](RBAC.md).

## Security baseline

- Scope all tenant-owned data to the active organization and authorized membership.
- Enforce module permissions with middleware and resource relationships with Policies.
- Keep student and parent actions self/relationship-scoped.
- Validate uploads and use private storage for protected assets.
- Keep credentials and secrets in environment variables.
- Rate-limit public authentication endpoints.
- Password reset revokes existing API tokens.
- Automated feature tests for cross-organization and role-boundary access are required before production.

## Current implementation boundaries

- Backend MVP features are implemented, but automated runtime verification is outstanding.
- Payment initiation, Midtrans notification verification, manual payment review, and full-refund workflows are implemented in the payment integration branch. Production reconciliation and live merchant verification remain required before launch.
- Production plan prices, quotas, and final billing configuration remain to be decided.
- Quasar frontend is a separate deliverable.
- Audit logs, automated notifications, scheduled cleanup, CI, and full deployment runbooks remain future work.

## Product scope and accepted target model

The accepted product direction is a Universal Learning & Student Success Platform, not a complex School Management System or University ERP. The platform focuses on learning content, educational activities, assessment, simple attendance, certificates, progress, reports, Social learning, competencies, learner portfolios, and pathways toward employment or further education. See [Business Model and Product Module Blueprint](architecture/business-model-and-module-blueprint.md).

The accepted commercial rule is **one operating education location = one license**. Organizations may represent private providers, government providers, or individual Bimbel owners. A franchise network is supported but is not mandatory. Education-segment plans are catalog classifications; they do not require separate applications or billing engines. The current implementation still has organization-scoped subscription behavior and must be audited/migrated before claiming location-license support is complete.

Complex registrar/faculty administration, KRS/KHS/transcripts, payroll, accounting, procurement, and general institutional ERP are explicitly outside the product scope. General attendance, certificates, and reports exist to represent learning activity.

Gamification is a target cross-module capability: validated activity events feed a server-side reward engine; XP and Points use separate immutable ledgers; Levels and Achievements derive from recorded activity. Other modules must not directly mutate reward balances. Reversals, actor/reason audit, idempotency, source validation, anti-abuse, and reconciliation are required. This is an architecture target, not a claim that the engine is already implemented.
