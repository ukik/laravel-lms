# API Reference

Base URL: `/api`

Protected endpoints require `Authorization: Bearer <sanctum-token>` and `Accept: application/json`.

## Health
- `GET /health` — API health check.

## Authentication
- `POST /register` — create account. Required: `name`, `email`, `password`, `password_confirmation`.
- `POST /login` — authenticate. Required: `email`, `password`.
- `POST /forgot-password` — request a reset link. Response is generic to avoid account enumeration.
- `POST /reset-password` — reset with `email`, `token`, `password`, and `password_confirmation`.
- `GET /me` — current user and organization memberships.
- `POST /logout` — revoke current token.

## Organizations
- `GET /organizations` — list active memberships.
- `POST /organizations` — create organization; creator becomes OWNER.
- `GET /organizations/{organization}` — view organization when an active member.

## Organization context
Send `X-Organization-Id: <id>` on organization-scoped requests. The `active.organization` middleware verifies active membership.

## Roles and permissions
All routes below require authentication and active organization context.

- `GET /organization/permissions` — read the code-defined permission catalog; requires `role.view`.
- `GET /organization/roles` — list roles and attached permissions; requires `role.view`.
- `POST /organization/roles` — create a custom role and attach permissions; requires `role.manage`.
- `PATCH /organization/roles/{role}` — update a custom role label and permission mapping; requires `role.manage`.
- `DELETE /organization/roles/{role}` — delete an unused custom role; requires `role.manage`.
- `PUT /organization/members/{user}/role` — assign a role; requires `member.manage`.
- `GET /organization/members` — list active members; requires `member.view`.

## Activity logs

- `GET /organization/activity-logs` — view the selected organization’s activity history; requires `activity.view` (OWNER/ADMIN by default).
- Optional query filters: `event=CREATE|UPDATE|DELETE`, `subject_type`, `actor_id`, `from`, `to`, and `per_page` (1–100). Results are newest first and include actor, affected model, before/after values, IP address, user agent, and request URL.
- Activity history is organization-scoped. Passwords, tokens, payment gateway payloads, proof file paths, and organization settings are excluded from change snapshots.

## Academic years and terms
- `GET/POST /organization/academic-years` — list/create academic years.
- `GET/PATCH/DELETE /organization/academic-years/{id}` — manage an academic year.
- `GET/POST /organization/academic-years/{id}/terms` — list/create terms.
- `PATCH/DELETE /organization/academic-terms/{id}` — update/delete a term.
Only one academic year per organization can be marked as current.

## School structure
All endpoints require a Sanctum token and `X-Organization-Id`.

| Method | Endpoint | Permission |
|---|---|---|
| GET/POST | `/organization/departments` | school_structure.view/manage |
| PATCH/DELETE | `/organization/departments/{id}` | school_structure.manage |
| GET/POST | `/organization/grade-levels` | school_structure.view/manage |
| PATCH/DELETE | `/organization/grade-levels/{id}` | school_structure.manage |
| GET/POST | `/organization/classrooms` | school_structure.view/manage |
| PATCH/DELETE | `/organization/classrooms/{id}` | school_structure.manage |
| GET/POST | `/organization/subjects` | school_structure.view/manage |
| PATCH/DELETE | `/organization/subjects/{id}` | school_structure.manage |

## Teacher assignments
| Method | Endpoint | Permission |
|---|---|---|
| GET | `/organization/teacher-assignments` | teacher_assignment.view |
| POST | `/organization/teacher-assignments` | teacher_assignment.manage |
| PATCH/DELETE | `/organization/teacher-assignments/{id}` | teacher_assignment.manage |

Create payload:
```json
{
  "academic_year_id": 1,
  "academic_term_id": 1,
  "teacher_id": 10,
  "subject_id": 2,
  "classroom_id": 3,
  "status": "ACTIVE"
}
```
The teacher must be an active organization member with the TEACHER role. The academic year, term, subject, and classroom must belong to the selected organization/year.

## Student enrollments
| Method | Endpoint | Permission |
|---|---|---|
| GET | `/organization/student-enrollments` | student_enrollment.view |
| POST | `/organization/student-enrollments` | student_enrollment.manage |
| PATCH/DELETE | `/organization/student-enrollments/{id}` | student_enrollment.manage |

Create payload:
```json
{
  "academic_year_id": 1,
  "student_id": 15,
  "classroom_id": 3,
  "enrolled_at": "2026-07-13",
  "status": "ACTIVE"
}
```
A student can have one enrollment per organization and academic year.

## Parent and guardian relationships
| Method | Endpoint | Permission |
|---|---|---|
| GET | `/organization/student-guardians` | student_guardian.view |
| POST | `/organization/student-guardians` | student_guardian.manage |
| PATCH/DELETE | `/organization/student-guardians/{id}` | student_guardian.manage |

Create payload:
```json
{
  "student_id": 15,
  "guardian_id": 20,
  "relationship": "MOTHER",
  "is_primary": true,
  "status": "ACTIVE"
}
```
Both users must be active members of the same organization, with STUDENT and PARENT roles respectively.

## Courses and lessons

All endpoints require authentication and active organization context.

- `GET/POST /organization/courses` — list/create courses; create requires `course.manage`.
- Course create/update accepts `teacher_assignment_id` to associate a course with a classroom, subject, and academic year/term teaching assignment. Teachers must select their own active assignment.
- `GET/PATCH/DELETE /organization/courses/{id}` — view/update/delete a course.
- `GET/POST /organization/courses/{courseId}/lessons` — list/create lessons.
- `PATCH/DELETE /organization/courses/{courseId}/lessons/{lessonId}` — update/delete a lesson.
- Courses with learning records and lessons with progress or uploaded files cannot be deleted; archive them instead.

## Learning

- `GET /organization/course-catalog` — published public courses.
- `POST /organization/courses/{courseId}/enroll` — enroll in a free course as an active STUDENT.
- `GET /organization/my-courses` — active and completed course enrollments.
- `GET /organization/my-courses/{courseId}` — course lessons and progress.
- `PUT /organization/courses/{courseId}/lessons/{lessonId}/progress` — save playback position or completion.

## Assessments and assignments

- `GET /organization/courses/{courseId}/assessments` — list assessments; requires `assessment.view`.
- `POST /organization/courses/{courseId}/assessments` — create assessment; requires `assessment.manage`.
- `PATCH/DELETE /organization/courses/{courseId}/assessments/{assessmentId}` — update/archive or delete an assessment.
- `GET/POST /organization/courses/{courseId}/assessments/{assessmentId}/questions` — list/create questions.
- `PATCH/DELETE /organization/courses/{courseId}/assessments/{assessmentId}/questions/{questionId}` — update/delete questions. Questions cannot be changed after attempts exist.
- `GET /organization/available-assessments` — assessments available to the learner.
- `POST /organization/assessments/{assessmentId}/attempts` — start an attempt.
- `POST /organization/assessments/{assessmentId}/attempts/{attemptId}/submit` — submit answers.
- `GET /organization/assessments/{assessmentId}/attempts/{attemptId}/result` — view own result.
- `GET /organization/courses/{courseId}/assignments` — list assignments; requires `assignment.view`.
- `POST /organization/courses/{courseId}/assignments` — create assignment; requires `assignment.manage`.
- `GET /organization/available-assignments` — assignments available to the learner.
- `POST /organization/assignments/{assignmentId}/submit` — submit text work.
- `GET /organization/courses/{courseId}/assignments/{assignmentId}/submissions` — list submissions.
- `PATCH /organization/courses/{courseId}/assignments/{assignmentId}/submissions/{submissionId}/grade` — grade a submission.

Assessment authoring, attempts, and grading require `assessment.manage`. Assignment deletion is blocked while submissions exist.

## Attendance and announcements

- `GET/POST /organization/attendance` — list/create attendance sessions.
- `GET /organization/attendance/{id}` — session details and enrolled students.
- `PUT /organization/attendance/{id}/records` — save attendance records.
- `GET /organization/my-attendance` — learner attendance.
- `GET/POST /organization/announcements` — list/create announcements.
- `PATCH/DELETE /organization/announcements/{id}` — update/delete announcements.
- `GET /organization/my-announcements` — announcements visible to the current member.
- `POST /organization/announcements/{id}/read` — mark an announcement as read.

## Parent access

A parent can access only students connected through an ACTIVE guardian relationship in the selected organization. The caller must also hold the PARENT organization role.

- `GET /organization/my-children` — list linked children.
- `GET /organization/my-children/{studentId}/attendance` — child attendance history.
- `GET /organization/my-children/{studentId}/learning` — child course progress, assessment attempts, and assignment submissions.

## Reports, files, video, and certificates

- `GET /organization/reports/overview` — organization summary.
- `GET /organization/reports/courses` — course enrollment and lesson summary.
- `GET /organization/reports/attendance` — attendance summary and sessions.
- `GET /organization/reports/students/{studentId}` — student learning and attendance report.
- `POST /organization/courses/{courseId}/lessons/{lessonId}/attachments` — upload a private lesson attachment.
- `POST /organization/assignments/{assignmentId}/submissions/{submissionId}/attachments` — attach a file to the current user's submission.
- `GET/DELETE /organization/attachments/{attachmentId}` — download/delete an authorized attachment.
- `POST /organization/courses/{courseId}/lessons/{lessonId}/video` — upload an own-video asset.
- `GET /organization/courses/{courseId}/lessons/{lessonId}/video` — request a short-lived signed playback URL.
- `POST /organization/my-courses/{courseId}/certificate` — issue a certificate after course completion.
- `GET /organization/my-certificates` — list own certificates.
- `GET /organization/my-certificates/{certificateId}/download` — download certificate PDF.
- `GET /certificates/verify/{verificationCode}` — public certificate verification.

## Billing

- `GET /organization/subscription-plans` — active global plan catalog.
- `GET /organization/subscription` — current organization subscription.
- `GET /organization/orders` — orders created by the current member.
- `GET /organization/invoices` — invoices created by the current member.
- `POST /organization/checkout` — active STUDENT members can create paid-course orders; OWNER/ADMIN can create organization subscription orders.
- `POST /organization/subscription/cancel` — schedule cancellation at the end of the current period.

Checkout creates a PENDING order, invoice, and payment record. It does not activate access. After checkout, call `POST /organization/orders/{order}/payment` with `payment_method=MIDTRANS` or `MANUAL`.

### Midtrans Snap
- Configure `MIDTRANS_SERVER_KEY`, `MIDTRANS_SIGNATURE_KEY`, `MIDTRANS_MERCHANT_ID`, and `MIDTRANS_IS_PRODUCTION`.
- The payment initialization endpoint returns `snap_token` and `redirect_url`; the Server Key is never returned.
- Configure Midtrans notification URL as `/api/payments/midtrans/notification`.
- The webhook validates `signature_key`, fetches the transaction status from Midtrans, and checks order ID, amount, and currency before fulfillment.
- Do not activate access from client-side Snap callbacks or redirects.

### Manual bank transfer
- Platform subscription bank accounts are configured through `LMS_PLATFORM_BANK_ACCOUNTS` as a JSON array, for example:
  ```dotenv
  LMS_PLATFORM_BANK_ACCOUNTS='[{"bank":"BCA","account_name":"Platform LMS","account_number":"YOUR_ACCOUNT_NUMBER","instructions":"Transfer the exact invoice amount."}]'
  ```
- Organization course-sale bank accounts are configured by OWNER/ADMIN using `PUT /organization/billing/bank-accounts`.
- The payer uploads proof using `POST /organization/payments/{payment}/proof` with multipart fields `proof` and optional `transfer_reference`.
- Organization OWNER/ADMIN review course-purchase payments through `GET /organization/payments/manual`, then approve or reject. Rejection requires `reason`.
- Platform SUPERADMIN reviews subscription payments through `GET /admin/payments/manual`, then approve or reject. Rejection requires `reason`.
- Platform SUPERADMIN can inspect late Midtrans settlements at `GET /admin/payments/reconciliation` and request a refund using `POST /admin/payments/{payment}/refund` with `reason`.
- After a manual bank transfer refund is actually sent, the authorized reviewer records it using `POST /organization/payments/{payment}/confirm-refund` or the platform equivalent `POST /admin/payments/{payment}/confirm-refund`, with `reason` and `refund_reference`.
- Proof files are stored on the private disk and can be downloaded only by the payer or the authorized reviewer.
- Set `users.is_superadmin=1` only for trusted platform operators, for example: `UPDATE users SET is_superadmin = 1 WHERE email = 'operator@example.com';`.

Both payment methods use the same idempotent subscription/course fulfillment services. Manual proof upload never grants access by itself. Orders that have expired cannot be manually approved. A late Midtrans settlement is flagged for platform reconciliation instead of automatically granting access. Midtrans full refunds are requested server-side and become `REFUNDED` after a verified notification confirms the bank/provider refund; manual refunds are recorded only after the recipient confirms the outbound transfer. Midtrans API refunds are available only for supported card/e-wallet/QRIS channels; unsupported channels must be refunded through the Midtrans dashboard and confirmed by the webhook. A refunded course purchase cancels its enrollment. A refunded organization subscription is marked expired so billing remains available; platform support must review any remaining paid period before restoring access; partial refunds and chargebacks enter the reconciliation queue. Paid course checkout requires an active organization subscription; subscription checkout remains available to OWNER/ADMIN after expiry.

Subscription responses include `effective_status`, calculated from the stored status and period timestamps. Order and payment responses also include `effective_status`; pending records become `EXPIRED` in API output after `expires_at`. Unpaid invoices expose `effective_status=OVERDUE` after `due_at`. These states are calculated without a scheduled database update. Use `Order::isPayable()` before accepting a payment confirmation.

The MVP does not require Laravel Scheduler or cron. Subscription, order, payment, and invoice time-based states are evaluated on demand. The `subscriptions:process` Artisan command remains available for optional manual database reconciliation, but it is not scheduled or required. Automated cleanup, reminders, and periodic reporting are deferred.


## Authorization boundaries

The API checks organization membership and RBAC permissions before controller actions. Laravel Policies then enforce resource scope.

- TEACHER course access is limited to courses linked to the teacher's active `teacher_assignment_id`.
- TEACHER attendance and student roster access is limited to assigned classrooms and academic years.
- TEACHER can read assigned school structure and academic years, but cannot manage school structure, academic years, teacher assignments, or guardian relationships.
- TEACHER announcement management is limited to their own announcements for assigned classrooms.
- OWNER/ADMIN manage organization-wide school data and reports.
- PARENT endpoints require the PARENT role and an active guardian relationship.
- OWNER cannot be reassigned or modified; only OWNER can assign/create ADMIN memberships and modify system-role permissions.
