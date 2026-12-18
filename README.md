# Laravel LMS

Multi-organization School Learning Management System API built with Laravel 13.

## Stack

- Laravel 13 / PHP 8.3+
- MySQL 8+
- Laravel Sanctum authentication
- Quasar + Vue 3 frontend (separate application)
- Shared database with organization-scoped records

## Backend MVP

- Authentication, password reset, and Sanctum tokens
- Multi-organization membership and RBAC permissions
- Academic years, terms, school structure, teacher assignments, student enrollment, and guardians
- Parent access to linked student attendance and learning records
- Courses, lessons, free enrollment, progress tracking, assessments, assignments, grading, and reports
- Attendance and announcements
- Private attachments, own-video storage, and signed playback URLs
- Certificates and public verification
- Organization subscription lifecycle, quotas, orders, invoices, and paid-course fulfillment service

Payment gateway integration and payment verification callbacks are intentionally deferred. Pending orders do not grant access.

## Quick start

```bash
git clone https://github.com/ukik/laravel-lms.git
cd laravel-lms
composer install
cp .env.example .env
php artisan key:generate
```

Configure MySQL and mail settings in `.env`, then run:

```bash
php artisan migrate --seed
php artisan serve
```

The seeder always creates the permission catalog. Demo data is created only when `APP_ENV=local` or `APP_ENV=testing`.

### Demo accounts

Local/testing demo seed creates 50 users:

- `owner@demo-school.test`
- `admin@demo-school.test`
- `teacher01@demo-school.test` through `teacher05@demo-school.test`
- `student01@demo-school.test` through `student43@demo-school.test`

Password for all demo accounts: `password`.

Do not run demo seeding in production. Set `APP_ENV=production` for production deployments.

## Scheduler

Subscription plan changes, subscription expiry, and pending order expiry are processed by the Laravel scheduler. Configure the server cron entry:

```cron
* * * * * cd /path/to/laravel-lms && php artisan schedule:run >> /dev/null 2>&1
```

## API

- Health: `GET /api/health`
- Authentication: `POST /api/register`, `POST /api/login`, `POST /api/forgot-password`, `POST /api/reset-password`
- Authenticated routes require `Authorization: Bearer <token>`.
- Organization-scoped routes require `X-Organization-Id: <organization-id>`.

See `docs/API.md`, `docs/ARCHITECTURE.md`, and `docs/RBAC.md`.

## Current limitations

- Payment gateway, signed payment webhooks, refunds, and automated payment reconciliation are not implemented.
- Subscription plan pricing and production quotas still need to be configured.
- Quasar frontend is maintained separately and is not included in this repository.
- Automated runtime tests and CI have not yet been completed.
