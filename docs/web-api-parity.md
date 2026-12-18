# Web Blade – API MVP Parity

Branch: `feature/web-blade-ui`

Dokumen ini menjadi checklist cakupan Web terhadap fitur MVP yang sudah tersedia di API. Web memakai session, Blade, Materialize CSS, dan jQuery; API JSON tetap dipertahankan sebagai sumber kontrak bisnis.

## Feature mapping

| Area MVP | API capability | Web counterpart |
|---|---|---|
| Authentication | Register, login, password reset, current user, logout | `Web/AuthController`, auth views, session user in layout/dashboard, logout |
| Organization | List, create, detail, members, add member | `Web/OrganizationController`, organization index/detail; `Web/AccessController` for members |
| Roles & permissions | Permission catalog, role CRUD, member role assignment | `Web/AccessController`, role and member DataTables/forms |
| Academic year & term | Year list/detail/CRUD, term list/create/update/delete | `Web/AcademicController`, year master DataTable and year detail/term DataTable |
| School structure | Department, grade level, classroom, subject CRUD | `Web/SchoolStructureController`, master DataTable and forms |
| School roster | Teacher assignments, student enrollments, student-guardian CRUD | `Web/SchoolRosterController`, master DataTables and forms |
| Courses & lessons | Course CRUD, lesson list/create/update/delete | `Web/CourseController`, `Web/LessonController`, course master/detail views |
| Assessments | Assessment CRUD, question CRUD, availability, attempts, submit, grading, results | `Web/AssessmentController`, authoring and learner views |
| Assignments | Assignment CRUD, availability, submissions, grading | `Web/AssignmentController`, authoring, submission and grading views |
| Attendance | Session list/create/detail, mark records, learner history | `Web/AttendanceController`, session CRUD and marking views |
| Announcements | CRUD, audience/classroom targeting, inbox and read status | `Web/AnnouncementController`, DataTable, create/edit forms and inbox |
| Reports & activity | Overview/course/attendance/student reports; activity log filters | `Web/ReportController`, `Web/ActivityLogController`, read-only report/log views |
| Student learning | Catalog, free enrollment, paid course purchase, my courses, lesson detail/progress | `Web/StudentLearningController`, catalog and learning views |
| Parent learning | Children, child attendance and learning summaries | `Web/ParentLearningController`, parent views |
| Attachments & video | Lesson/submission uploads, scoped download/delete, video upload/playback | `Web/CourseAssetController`, course/assignment views; signed stream endpoint is shared |
| Certificates | Issue, personal list, PDF download, public verification | `Web/CertificateController`, certificate list, PDF and public verification page |
| Billing & payments | Plans, subscription, orders, invoices, checkout, Midtrans/manual payment, review, refunds, bank settings | `Web/BillingController`, billing, manual payment, review and reconciliation views |

## Subscription feature enforcement

Web routes now use `subscription.web.feature` for the same feature groups gated by API: `assessments`, `attendance`, `announcements`, `reports`, `video_streaming`, and `certificates`. Assignment routes intentionally do not add a feature gate because the corresponding API routes do not use one. The middleware respects scheduled plan changes and redirects to the billing page when access is unavailable.

## API-only transport endpoints

- `/health` remains an API health endpoint.
- Midtrans notification remains API-only because it is a server-to-server webhook; browser redirects never mark an order paid.
- The signed video stream endpoint remains shared by Web playback and performs server-side membership, subscription, plan-feature, enrollment/preview, and file checks.
- `/me` is represented by the authenticated session user in the Web layout and dashboard; it is not a separate editable profile feature.

## Verification status

- Static route/controller/view mapping has been reviewed and missing Web detail flows for organizations, academic years, and public certificate verification were added.
- Role, announcement, and academic-year master lists use DataTables; academic terms have a DataTable on the detail page.
- Manual-payment approval retry and Midtrans refund retry are exposed in the Web UI.
- Runtime verification is still required: PHP lint, `php artisan route:list`, migrations/seeding, role-by-role browser flows, upload/download/stream checks, payment sandbox/webhook checks, and regression tests. Do not treat this document as evidence that runtime tests passed.
