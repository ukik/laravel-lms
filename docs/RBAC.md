# Role, Permission, Policy & ACL

## Authorization model

Authorization is organization-scoped. A user can have different roles in different organizations; the role is resolved from the active `organization_user` membership and its `role_id`.

The backend uses three layers:

1. `active.organization` verifies the active organization membership.
2. `organization.permission:<key>` middleware checks the permission attached to the member's organization role.
3. Laravel Policies enforce resource-level rules after the permission check, including course assignment, classroom, and academic-year ownership.

Policies are used for model/resource authorization. A separate Gate catalog is not needed for these rules because the permissions are already checked by middleware and the restrictions depend on resource relationships.

## Built-in roles

| Role | Default access |
|---|---|
| OWNER | Full organization permissions; controls system roles and ADMIN assignment. |
| ADMIN | Organization management and full default module permissions; cannot modify system roles or appoint another ADMIN. |
| TEACHER | Assigned courses, lessons, assessments, assignments, attendance, announcements, and assigned classroom roster/structure reads. |
| STUDENT | Own enrollments, progress, assessment attempts, submissions, attendance, and certificates. |
| PARENT | Only children connected through an active guardian relationship. |

Custom roles can be created and assigned permissions by an authorized organization administrator.

## Permission catalog

Permission definitions are code-controlled and seeded by `PermissionSeeder`. The API exposes the catalog as read-only. ACL CRUD applies to organization roles and their permission mappings, not to creating arbitrary permission keys at runtime.

Core keys include:

- Organization and members: `organization.view`, `organization.update`, `member.view`, `member.manage`
- ACL: `role.view`, `role.manage`
- Courses and lessons: `course.view`, `course.manage`, `lesson.manage`
- Assessments: `assessment.view`, `assessment.manage`
- Assignments: `assignment.view`, `assignment.manage`
- School setup: `academic_year.view`, `academic_year.manage`, `school_structure.view`, `school_structure.manage`
- Roster: `teacher_assignment.view`, `teacher_assignment.manage`, `student_enrollment.view`, `student_enrollment.manage`, `student_guardian.view`, `student_guardian.manage`
- Attendance and communication: `attendance.view`, `attendance.manage`, `announcement.view`, `announcement.manage`
- Reports and billing: `report.view`, `billing.view`, `billing.manage`

Run `php artisan db:seed --class=PermissionSeeder` after adding or changing permission definitions.

## Teacher resource boundaries

- Each course has a nullable `teacher_assignment_id` referencing a teacher assignment (classroom + subject + academic year/term).
- A teacher can create a course only using their own active teacher assignment.
- A teacher can view, update, and manage lessons, assessments, and assignments only for courses linked to their active assignment.
- Attendance list/detail/mark/create operations are limited to assigned classrooms and academic years.
- Teacher roster reads are limited to their own assignments and students enrolled in assigned classrooms/academic years. Teachers can manage student enrollments only inside those scopes.
- Teachers can read only assigned school structure and academic-year data. They cannot manage school structure, academic years, terms, teacher assignments, or guardian relationships.
- Teacher announcements must target one of their assigned classrooms and may target students or parents. Teachers can manage only announcements they created.
- Organization-wide reports are restricted to OWNER and ADMIN.
- Private lesson attachments and video playback use the same course assignment scope.

## ACL endpoints

All endpoints require a Sanctum token, `X-Organization-Id`, active membership, and the listed permission.

| Method | Endpoint | Permission | Purpose |
|---|---|---|---|
| GET | `/organization/permissions` | `role.view` | Read permission catalog |
| GET | `/organization/roles` | `role.view` | Read roles and assigned permissions |
| POST | `/organization/roles` | `role.manage` | Create custom role and attach permissions |
| PATCH | `/organization/roles/{role}` | `role.manage` | Update label and permission mapping |
| DELETE | `/organization/roles/{role}` | `role.manage` | Delete an unused custom role |
| PUT | `/organization/members/{user}/role` | `member.manage` | Assign role to an active member |

Example create/update payload:

```json
{
  "name": "ACADEMIC_COORDINATOR",
  "label": "Academic Coordinator",
  "permissions": [
    "course.view",
    "assessment.view",
    "assignment.view",
    "report.view"
  ]
}
```

Assign role payload:

```json
{
  "role_id": 4
}
```

## System-role protection

- System roles cannot be deleted.
- OWNER is immutable and cannot be reassigned through normal member-role endpoints.
- Only OWNER can modify system-role permission mappings or assign/create an ADMIN membership.
- A custom role cannot be deleted while any organization member is assigned to it.
- Every role lookup and membership change is scoped to the active organization.
