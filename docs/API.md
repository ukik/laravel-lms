# API Reference

Base URL: \`/api\`

All responses use JSON. Protected endpoints require:

\`\`\`
Authorization: Bearer <sanctum-token>
Accept: application/json
\`\`\`

## Health
- \`GET /health\` — API health check.

## Authentication
- \`POST /register\` — create account.
  - Required: \`name\`, \`email\`, \`password\`, \`password_confirmation\`.
  - Optional: \`device_name\`.
- \`POST /login\` — authenticate and issue a Sanctum token.
  - Required: \`email\`, \`password\`.
  - Optional: \`device_name\`.
- \`GET /me\` — current user and organization memberships.
- \`POST /logout\` — revoke the current access token.

## Organizations
Protected by Sanctum.

- \`GET /organizations\` — list active organization memberships.
- \`POST /organizations\` — create an organization; creator becomes \`OWNER\`.
- \`GET /organizations/{organization}\` — view an organization when an active member.

Example organization creation:

\`\`\`json
{
  "name": "Sekolah Contoh",
  "email": "admin@sekolahcontoh.sch.id",
  "phone": "021000000"
}
\`\`\`

## Active organization context

Organization-scoped endpoints use the \`X-Organization-Id\` request header. The \`active.organization\` middleware verifies that the authenticated user has an ACTIVE membership before the request continues.

Example:

\`\`\`
X-Organization-Id: 12
\`\`\`

- \`GET /organization/members\` — list active members of the selected organization.

Every future organization-owned endpoint must use this middleware and scope its queries to the active organization.

## Initial membership roles

\`OWNER\`, \`ADMIN\`, \`TEACHER\`, \`STUDENT\`, \`PARENT\`.

Role management and invitation workflows are planned for the next iteration.