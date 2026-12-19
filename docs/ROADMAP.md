# Development Roadmap

This roadmap reflects the current Laravel LMS backend repository. A checked item means the implementation or policy has been added to the codebase; it does not imply that automated runtime tests or production verification have passed. Current commercial assumptions and unresolved decisions are tracked in [Business Model and Module Blueprint](architecture/business-model-and-module-blueprint.md).

## Phase 1 — Foundation

- [x] Laravel 13 API bootstrap and health endpoint
- [x] Sanctum registration, login, logout, current-user, and password reset
- [x] Organization create/list/show and active membership context
- [x] Organization-scoped roles, permission catalog, and permission middleware
- [x] Organization ACL CRUD for custom roles and role-permission mappings
- [x] Laravel Policies for resource-level authorization
- [x] Rate limits for public authentication endpoints
- [x] Demo seeder with 50 users, restricted to local/testing environments
- [ ] Automated feature tests and CI

## Phase 2 — School management

- [x] Academic years and terms
- [x] Departments, grade levels, classrooms, and subjects
- [x] Teacher assignments
- [x] Student enrollments and parent/guardian relationships
- [x] Parent access to linked student attendance and learning records
- [x] Attendance sessions and student attendance records
- [x] Organization announcements with audience targeting and read status

## Phase 3 — Learning

- [x] Course CRUD and lesson authoring
- [x] Teacher course access scoped to active teacher assignments
- [x] Free course enrollment for active students
- [x] Lesson progress and course completion tracking
- [x] Assessment authoring, attempts, objective auto-grading, and manual grading
- [x] Assignment authoring, text/file submissions, grading, and feedback
- [x] Learning reports and student reports
- [x] Private attachments
- [x] Certificates, PDF download, and public verification
- [x] Own-video storage and signed playback URLs

## Phase 4 — Hybrid business model

- [x] Organization subscription lifecycle
- [x] Subscription renewal and cancellation at period end
- [x] Scheduled subscription plan changes
- [x] Subscription quotas and feature entitlements
- [x] Checkout orders, invoices, and pending payment records
- [x] Idempotent organization subscription activation service
- [x] Idempotent paid-course fulfillment service
- [x] On-demand subscription/order/payment/invoice time-state evaluation without Scheduler
- [ ] Configure production subscription plans, prices, quotas, and billing rules
- [x] Select Midtrans Snap as the MVP payment gateway
- [x] Midtrans Snap transaction creation and signed webhook verification
- [x] Manual bank transfer proof upload and admin approval/rejection
- [x] Idempotent payment fulfillment for both payment methods
- [x] No-refund policy documented; payment reversals and chargebacks handled as transaction reconciliation, not customer refund workflows
- [ ] Live merchant credentials, webhook registration, and production payment/chargeback reconciliation
- [ ] Automated billing, webhook, and payment concurrency tests
- [ ] Coupon and promotion rules (deferred; require separate business policy)

## Phase 5 — Production readiness

- [x] Tenant-scoped controller authorization and role boundaries (implementation baseline)
- [x] Teacher course/classroom authorization scope and controller Policies
- [x] Organization ACL CRUD and permission catalog endpoint
- [x] Shared-hosting-friendly subscription enforcement without mandatory Scheduler
- [ ] Automated API/feature tests for OWNER, ADMIN, TEACHER, STUDENT, PARENT, and custom roles
- [ ] Cross-organization isolation and authorization regression tests
- [ ] Billing, payment idempotency, and concurrency tests
- [ ] CI pipeline and automated PHP lint/test checks
- [x] Organization-scoped activity history for CREATE, UPDATE, and DELETE
- [ ] Notifications and optional queued jobs
- [ ] Deployment, monitoring, backup, and recovery documentation
- [ ] Production security review and operational verification

## Separate application work

- [ ] Quasar + Vue 3 frontend application
- [ ] Frontend authentication and organization switching
- [ ] Role-aware navigation and ACL management UI
- [ ] School administration, learning, attendance, reports, and billing screens

## Runtime and hosting strategy

The current MVP does not require Redis, a queue worker, Laravel Scheduler, or cron for core subscription access enforcement. Time-sensitive business states are calculated when relevant records are accessed. Periodic cleanup, reminders, and non-critical background work may be introduced later when the hosting environment supports them.

## Current status

The repository has broad backend MVP feature coverage. It is not yet production-verified. The next recommended milestone is automated authorization/tenant-isolation and billing lifecycle tests, followed by sandbox/live Midtrans verification and production deployment preparation.
