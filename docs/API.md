# API Reference

Base URL: `/api`

Protected endpoints require `Authorization: Bearer <sanctum-token>` and `Accept: application/json`.

## Health
- `GET /health` — API health check.

## Authentication
- `POST /register` — create account. Required: `name`, `email`, `password`, `password_confirmation`.
- `POST /login` — authenticate. Required: `email`, `password`.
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
