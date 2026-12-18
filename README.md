# Laravel LMS

Multi-organization School Learning Management System API built with Laravel 13.

## Project status

The repository contains the **backend MVP foundation** for a school-focused LMS with a hybrid business model. It supports organization-scoped school administration, learning delivery, assessments, attendance, reporting, certificates, private media, role-based access control, and subscription/billing foundations.

The Quasar + Vue 3 frontend is a separate application and is not included in this repository. The backend payment integration supports Midtrans Snap and manual bank transfer, with admin verification.

## Technology stack

- PHP 8.3+
- Laravel 13
- MySQL 8+
- Laravel Sanctum (API token authentication)
- Laravel Policies + organization-scoped permission middleware (RBAC/ACL)
- Private Laravel storage for protected attachments and own-video assets
- Quasar + Vue 3 frontend (separate repository/application)

Redis, queue workers, and Laravel Scheduler are not required for the current MVP.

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
- Public course catalog and free-course enrollment for eligible students.
- Course enrollment and lesson progress tracking.
- Assessments, questions, learner attempts, objective auto-grading, and manual grading.
- Assignments, text/file submissions, grading, and instructor feedback.
- Attendance sessions and attendance records.
- Announcements with audience/classroom targeting and read tracking.
- Parent views for linked students' attendance and learning summaries.
- Organization and student learning reports.

### Learning content and credentials
- Private lesson attachments and submission attachments.
- Own-video upload/storage with short-lived signed playback URLs.
- Course completion certificates, PDF download, and public certificate verification.

### Subscription and billing foundation
- Organization subscription plans and subscription lifecycle.
- Renewal, cancellation at period end, and scheduled plan changes.
- Subscription quotas and feature entitlements.
- Checkout orders, invoices, and pending payment records.
- Idempotent subscription activation and paid-course fulfillment services.
- Midtrans Snap transaction creation, signed notification verification, and server-side transaction status checks.
- Manual bank transfer instructions, private proof upload, admin approval/rejection, and review audit trail.
- Midtrans refund requests and manual refund confirmation.
- Pending orders do not grant access. Activation follows trusted Midtrans verification or authorized manual approval.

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

- Live Midtrans merchant credentials, webhook registration, and production payment/refund reconciliation must be configured and verified before launch.
- Production subscription plans, prices, and quotas need business configuration.
- Quasar frontend is separate and is not included here.
- Automated feature/security tests, concurrency tests, and CI remain outstanding.
- Automated notifications, scheduled cleanup, and other periodic background jobs are deferred.
- Production deployment, monitoring, backup, and operational runbooks still need completion.

This repository should be treated as an implemented backend MVP foundation, not yet as a fully verified production release.
