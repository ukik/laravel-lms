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

- `GET /organization/roles` — list roles; requires `role.view`.
- `POST /organization/roles` — create role; requires `role.manage`.
- `PATCH /organization/roles/{role}` — update label and permissions; requires `role.manage`.
- `PUT /organization/members/{user}/role` — assign a role; requires `member.manage`.
- `GET /organization/members` — list active members; requires `member.view`.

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

- `GET/POST /organization/courses/{courseId}/assessments` — list/create assessments.
- `PATCH/DELETE /organization/courses/{courseId}/assessments/{assessmentId}` — update/archive or delete an assessment.
- `GET/POST /organization/courses/{courseId}/assessments/{assessmentId}/questions` — list/create questions.
- `PATCH/DELETE /organization/courses/{courseId}/assessments/{assessmentId}/questions/{questionId}` — update/delete questions. Questions cannot be changed after attempts exist.
- `GET /organization/available-assessments` — assessments available to the learner.
- `POST /organization/assessments/{assessmentId}/attempts` — start an attempt.
- `POST /organization/assessments/{assessmentId}/attempts/{attemptId}/submit` — submit answers.
- `GET /organization/assessments/{assessmentId}/attempts/{attemptId}/result` — view own result.
- `GET/POST /organization/courses/{courseId}/assignments` — list/create assignments.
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

A parent can access only students connected through an ACTIVE guardian relationship in the selected organization.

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
- `POST /organization/checkout` — create an organization subscription or paid-course order.
- `POST /organization/subscription/cancel` — schedule cancellation at the end of the current period.

Checkout creates a PENDING order, invoice, and payment record. It does not activate access. A trusted payment integration must verify payment and then call the corresponding subscription or course-purchase fulfillment service.
