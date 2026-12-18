# Development Roadmap

## Phase 1 — Foundation
- [x] Laravel 13 API bootstrap and health endpoint
- [x] Sanctum registration, login, logout, current-user, and password reset
- [x] Organization create/list/show and active membership context
- [x] Organization-scoped roles, permissions, and middleware
- [x] Rate limits for public authentication endpoints
- [x] Demo seeder with 50 users, protected to local/testing environments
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
- [x] Free course enrollment for active students
- [x] Lesson progress and course completion tracking
- [x] Quiz/exam authoring, attempts, objective auto-grading, and manual grading
- [x] Assignment authoring, text/file submissions, grading, and feedback
- [x] Learning reports
- [x] Private attachments
- [x] Certificates, PDF download, and public verification
- [x] Own-video storage and signed playback URLs

## Phase 4 — Hybrid business model
- [x] Organization subscription lifecycle, renewal, cancellation, and scheduled plan changes
- [x] Subscription quotas and feature entitlements
- [x] Checkout orders, invoices, and pending payment records
- [x] Idempotent organization subscription activation service
- [x] Idempotent paid-course fulfillment service
- [ ] Configure production subscription plans, prices, and quotas
- [ ] Payment gateway integration, signed webhooks, refunds, and reconciliation
- [ ] Coupon and promotion rules

## Phase 5 — Production readiness
- [x] Subscription scheduler and expiry processing
- [x] Database integrity and tenant-scope code audit (ongoing)
- [x] Teacher course/classroom authorization scope and controller Policies
- [x] Organization ACL CRUD and permission catalog endpoint
- [ ] Automated API/feature tests, concurrency tests, and CI
- [ ] Audit logs and activity history
- [ ] Notifications and queued jobs
- [ ] Deployment, monitoring, and backup documentation

## Current status

Backend feature coverage is substantially implemented, but production readiness remains blocked on business configuration, authorization-scope decisions, and automated runtime verification.
