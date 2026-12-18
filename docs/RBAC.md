# Role & Permission Management

Roles belong to an organization. A user can have different roles in different organizations.

## Built-in permission keys

- \`organization.view\`, \`organization.update\`
- \`member.view\`, \`member.manage\`
- \`role.view\`, \`role.manage\`
- \`course.view\`, \`course.manage\`
- \`lesson.manage\`
- \`assessment.manage\`
- \`report.view\`

Run \`php artisan db:seed\` to create the permission catalog.

## Middleware

Use both middleware aliases on organization-scoped routes:

\`\`\`php
Route::middleware(['auth:sanctum', 'active.organization'])->group(function () {
    Route::get('/organization/roles', [RoleController::class, 'index'])
        ->middleware('organization.permission:role.view');

    Route::post('/organization/roles', [RoleController::class, 'store'])
        ->middleware('organization.permission:role.manage');
});
\`\`\`

The permission middleware resolves the user's role through the active organization's membership and checks permissions attached to that organization's role.

## API

- \`GET /organization/roles\` — list roles and permissions.
- \`POST /organization/roles\` — create a role.
- \`PATCH /organization/roles/{role}\` — update its label and permission list.
- \`PUT /organization/members/{user}/role\` — assign a role to a member.

Create role request:

\`\`\`json
{
  "name": "ACADEMIC_COORDINATOR",
  "label": "Academic Coordinator",
  "permissions": ["course.view", "course.manage", "report.view"]
}
\`\`\`

Assign role request:

\`\`\`json
{
  "role_id": 4
}
\`\`\`

Always scope role lookups to the active organization. Never accept a role ID from another organization.