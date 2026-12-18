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