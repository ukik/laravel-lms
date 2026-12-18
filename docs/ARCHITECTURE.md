# Architecture

## Application shape

- Laravel 13 REST API.
- Quasar + Vue 3 frontend is maintained separately.
- One shared MySQL database with organization-scoped business records.
- Redis is the planned cache, queue, and rate-limit backend.

## Multi-organization model

A user can belong to multiple organizations. Membership-specific roles and status are stored in `organization_user`; do not put an organization-specific role on the global user record.

Every organization-owned query must be scoped by the authenticated user's active organization and authorized membership. Never trust an `organization_id` supplied by the client without checking membership and permission.

## Initial domain

- Organization: tenant / school / learning provider.
- Organization membership: user, role, status, joined date.
- Course: organization-owned learning product.
- Lesson: ordered learning unit inside a course.
- Future domains: academic years, classrooms, subjects, enrollments, progress, assessments, assignments, subscriptions, payments, media, certificates.

## Video delivery

The LMS stores provider metadata and playback identifiers, not video binaries. Start with YouTube embeds for public/free material. For protected paid content, use a streaming provider with signed playback tokens. Do not expose private source URLs or provider secrets to clients.

## API

- Prefix: `/api`
- Health: `GET /api/health`
- Current authenticated user: `GET /api/user` (Sanctum)

## Security baseline

- Enforce authorization in Laravel policies/middleware.
- Scope all tenant-owned data.
- Validate uploads and use private storage for protected assets.
- Keep credentials in environment variables.
- Add feature tests for cross-organization access before exposing tenant endpoints.