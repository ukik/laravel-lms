# Development Roadmap

## Phase 1 — Foundation
- [x] Laravel 13 project manifest and application bootstrap
- [x] API health endpoint
- [x] User, organization, membership, course, and lesson schema
- [x] Sanctum token registration, login, current-user, and logout endpoints
- [x] Organization create, list, and member access checks
- [x] Active organization context middleware
- [x] Role and permission schema, middleware, and API endpoints
- [ ] Complete Laravel skeleton and install dependencies
- [ ] Run migrations and automated tests in PHP 8.3+ environment
- [ ] Add invitation workflow and expanded authorization tests

## Phase 2 — School management
- [x] Academic years and terms
- [x] Departments, grade levels, classrooms, and subjects
- [x] Teacher assignments
- [x] Student enrollments
- [x] Parent and guardian relationships
- [x] Attendance sessions and student attendance records
- [x] Organization announcements with audience targeting and read status

## Phase 3 — Learning
- [x] Course CRUD and lesson authoring
- [x] Free course enrollment for active students
- [x] Lesson progress and course completion tracking
- [x] Quiz/exam authoring, attempts, and automatic objective grading
- [x] Assignment authoring, text submissions, grading, and feedback
- [x] Learning reports (organization overview, course summary, attendance, and student progress)
- [ ] File attachments and certificates

## Phase 4 — Hybrid business model
- [x] Organization plan catalog and subscription order records
- [x] Orders, invoices, and pending payment records
- [ ] Payment gateway integration, verified webhooks, and refunds
- [ ] Coupon and promotion rules
- [ ] Secure media playback integration

## Phase 5 — Production readiness
- [ ] Audit logs and activity history
- [ ] Notifications and queued jobs
- [ ] API rate limits and observability
- [ ] Automated tests and CI
- [ ] Deployment and backup documentation