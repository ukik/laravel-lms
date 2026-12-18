# API Reference

Base URL: \`/api\`

Protected endpoints require \`Authorization: Bearer <sanctum-token>\` and \`Accept: application/json\`.

## Health
- \`GET /health\` — API health check.

## Authentication
- \`POST /register\` — create account. Required: \`name\`, \`email\`, \`password\`, \`password_confirmation\`.
- \`POST /login\` — authenticate. Required: \`email\`, \`password\`.
- \`GET /me\` — current user and organization memberships.
- \`POST /logout\` — revoke current token.

## Organizations
- \`GET /organizations\` — list active memberships.
- \`POST /organizations\` — create organization; creator becomes OWNER.
- \`GET /organizations/{organization}\` — view organization when an active member.

## Organization context
Send \`X-Organization-Id: <id>\` on organization-scoped requests. The \`active.organization\` middleware verifies active membership.

## Roles and permissions
All routes below require authentication and active organization context.

- \`GET /organization/roles\` — list roles; requires \`role.view\`.
- \`POST /organization/roles\` — create role; requires \`role.manage\`.
- \`PATCH /organization/roles/{role}\` — update label and permissions; requires \`role.manage\`.
- \`PUT /organization/members/{user}/role\` — assign a role; requires \`member.manage\`.
- \`GET /organization/members\` — list active members; requires \`member.view\`.

Role create body:

\`\`\`json
{
  "name": "ACADEMIC_COORDINATOR",
  "label": "Academic Coordinator",
  "permissions": ["course.view", "course.manage", "report.view"]
}
\`\`\`

Assign role body:

\`\`\`json
{
  "role_id": 4
}
\`\`\`

Permission catalog: run \`php artisan db:seed\` before using role management. Permission keys are documented in \`docs/RBAC.md\`.

## Academic years and terms

All endpoints below require a Sanctum token and the `X-Organization-Id` header.

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/api/organization/academic-years` | `academic_year.view` |
| POST | `/api/organization/academic-years` | `academic_year.manage` |
| GET | `/api/organization/academic-years/{id}` | `academic_year.view` |
| PATCH | `/api/organization/academic-years/{id}` | `academic_year.manage` |
| DELETE | `/api/organization/academic-years/{id}` | `academic_year.manage` |
| GET | `/api/organization/academic-years/{id}/terms` | `academic_year.view` |
| POST | `/api/organization/academic-years/{id}/terms` | `academic_year.manage` |
| PATCH | `/api/organization/academic-terms/{id}` | `academic_year.manage` |
| DELETE | `/api/organization/academic-terms/{id}` | `academic_year.manage` |

Academic year and term statuses are `DRAFT`, `ACTIVE`, or `COMPLETED`. Only one academic year per organization can be marked as current by the API.


## School structure

All endpoints require a Sanctum token and `X-Organization-Id`.

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/api/organization/departments` | `school_structure.view` |
| POST | `/api/organization/departments` | `school_structure.manage` |
| PATCH | `/api/organization/departments/{id}` | `school_structure.manage` |
| DELETE | `/api/organization/departments/{id}` | `school_structure.manage` |
| GET/POST | `/api/organization/grade-levels` | view/manage |
| PATCH/DELETE | `/api/organization/grade-levels/{id}` | `school_structure.manage` |
| GET/POST | `/api/organization/classrooms` | view/manage |
| PATCH/DELETE | `/api/organization/classrooms/{id}` | `school_structure.manage` |
| GET/POST | `/api/organization/subjects` | view/manage |
| PATCH/DELETE | `/api/organization/subjects/{id}` | `school_structure.manage` |

Create payload examples:

```json
{ "name": "Science", "code": "SCI", "description": "Science department" }
```

```json
{ "name": "Grade 7", "code": "G7", "sequence": 7 }
```

```json
{ "name": "Class 7A", "code": "7A", "grade_level_id": 1, "capacity": 32 }
```

```json
{ "name": "Mathematics", "code": "MATH", "department_id": 1 }
```
