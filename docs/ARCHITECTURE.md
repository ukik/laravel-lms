# Architecture

## Application shape
- Laravel 13 REST API.
- Quasar + Vue 3 frontend is maintained separately.
- One shared MySQL database with organization-scoped business records.
- Redis is planned for cache, queues, and rate limits.

## Multi-organization model
A user can belong to multiple organizations. Membership-specific roles and status are stored in organization_user, not on the global user record.
Every organization-owned query must be scoped by the authenticated user's active organization and authorized membership. Never trust a client-supplied organization_id without checking membership and permission.

## School operations
- Academic years, terms, departments, grade levels, classrooms, subjects, teacher assignments, student enrollments, and guardians are organization-scoped.
- Attendance sessions belong to a classroom and date. Records are accepted only for students actively enrolled in that classroom.
- Announcements support ALL, STUDENTS, TEACHERS, PARENTS, OWNER, and ADMIN audiences, optional classroom targeting, publication windows, and per-user read tracking.
- Guardian announcement visibility is limited to announcements for classrooms in which their linked students are actively enrolled. Parents can also view linked children, attendance, and learning summaries through parent-scoped endpoints.

## Learning domain
- Organization-owned courses and ordered lessons; each course can be linked to a teacher assignment that defines its classroom, subject, and academic-year scope.
- Course enrollment gives a student access to a course.
- Lesson progress stores playback position and completion state.
- Self-enrollment currently supports active STUDENT members and published free courses only.
- Paid enrollment must wait for verified payment/order processing; never grant access from a client-supplied payment flag.
- Assessments belong to courses and organizations; attempts and answers are scoped to enrolled learners.
- Objective questions (single choice, multiple choice, true/false) are auto-graded. Short-answer and essay responses require manual grading.
- Assignments support text submissions, private file attachments, due dates, scores, and instructor feedback.
- Video binaries are stored on a private disk; lessons reference video assets and playback is delivered through short-lived signed URLs.

## Video delivery
Own-video uploads are stored on a private disk and served through short-lived signed URLs. External providers can be added through the lesson video metadata. Do not expose private source URLs or provider secrets to clients.

## API
- Prefix: /api
- Health: GET /api/health
- Current authenticated user: GET /api/me

## Security baseline
- Enforce authorization with organization permission middleware and Laravel Policies.
- Course records are linked to teacher assignments; teacher course, lesson, assessment, assignment, attendance, roster, attachment, and video access is scoped to assigned classrooms/subjects and academic years.
- ACL provides organization role CRUD and role-permission mapping; the permission catalog is code-defined and read-only through the API.
- OWNER and ADMIN manage organization-wide data; TEACHER access is assignment-scoped; STUDENT and PARENT actions are self/relationship-scoped.
- Scope all tenant-owned data.
- Validate uploads and use private storage for protected assets.
- Keep credentials in environment variables.
- Public authentication endpoints are rate-limited; password reset revokes existing API tokens.
- Automated feature tests for cross-organization and role-boundary access are still required before production.

## Billing and subscriptions
- Subscription plans are global catalog records; an organization subscription is scoped to one organization.
- Orders and invoice line items preserve a price/name snapshot at checkout.
- Course purchase and organization subscription checkouts create PENDING orders and payment records.
- A pending order never grants course access or activates an organization subscription.
- Paid course fulfillment and organization subscription activation services are idempotent and must only be called after a trusted payment integration has verified payment. Payment gateway callbacks must be signature-verified before changing payment/order/invoice status or granting entitlements. Gateway integration is intentionally provider-neutral and pending provider selection.
- MVP does not require Laravel Scheduler, cron, Redis, or a queue worker for subscription enforcement. Subscription access is calculated from `starts_at`, `ends_at`, and any paid scheduled plan change at request time.
- Expired subscriptions are reported as `effective_status=EXPIRED` without requiring a database status update. The original stored status remains available for audit/history.
- Pending orders and payments expose `effective_status=EXPIRED` after `expires_at`; order helpers also provide `isExpired()` and `isPayable()` for payment verification.
- Billing endpoints remain accessible when an organization subscription expires. All other organization-scoped operations require active subscription access. Paid course checkout also requires an active organization subscription.
- Periodic cleanup, reminders, and other non-critical background tasks are deferred; stale records are handled when accessed or queried.
