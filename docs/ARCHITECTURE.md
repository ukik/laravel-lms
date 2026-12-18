# Architecture

## Application shape
- Laravel 13 REST API.
- Quasar + Vue 3 frontend is maintained separately.
- One shared MySQL database with organization-scoped business records.
- Redis is planned for cache, queues, and rate limits.

## Multi-organization model
A user can belong to multiple organizations. Membership-specific roles and status are stored in organization_user, not on the global user record.
Every organization-owned query must be scoped by the authenticated user's active organization and authorized membership. Never trust a client-supplied organization_id without checking membership and permission.

## Learning domain
- Organization-owned courses and ordered lessons.
- Course enrollment gives a student access to a course.
- Lesson progress stores playback position and completion state.
- Self-enrollment currently supports active STUDENT members and published free courses only.
- Paid enrollment must wait for verified payment/order processing; never grant access from a client-supplied payment flag.
- Assessments belong to courses and organizations; attempts and answers are scoped to enrolled learners.
- Objective questions (single choice, multiple choice, true/false) are auto-graded. Short-answer and essay responses require manual grading.
- Correct answers are excluded from learner attempt payloads.
- Assignments support text submissions, due dates, scores, and instructor feedback. File upload support is pending.
- Video binaries are not stored in MySQL; lessons store provider metadata and playback identifiers.

## Video delivery
Use YouTube embeds for public/free material initially. For protected paid content, use a streaming provider with signed playback tokens. Do not expose private source URLs or provider secrets to clients.

## API
- Prefix: /api
- Health: GET /api/health
- Current authenticated user: GET /api/me

## Security baseline
- Enforce authorization in Laravel policies/middleware.
- Scope all tenant-owned data.
- Validate uploads and use private storage for protected assets.
- Keep credentials in environment variables.
- Add feature tests for cross-organization access before production