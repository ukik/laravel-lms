# Laravel LMS

Multi-organization Learning Management System (LMS) API built with Laravel 13.

## Project direction

- **Product:** School-oriented LMS for organizations (schools, institutions, and learning providers).
- **Architecture:** Shared database with organization-scoped records.
- **Business model:** Hybrid access (free and paid learning content).
- **Frontend:** Quasar + Vue 3 (separate application).
- **Backend:** Laravel REST API.

## Technology

- PHP 8.3+
- Laravel 13
- MySQL 8+
- Redis (cache, queues, and sessions when required)
- Laravel Sanctum (API token authentication)

> Laravel does not publish a separate LTS release track. This project targets Laravel 13 and follows its official support window.

## Initial scope

1. Authentication and user accounts
2. Organizations and memberships
3. Roles and permissions
4. Academic structure (academic years, classrooms, subjects)
5. Courses, sections, and lessons
6. Enrollments and learning progress
7. Quizzes and assessments
8. Assignments and submissions
9. Subscription and paid-content foundations

## Getting started

This repository contains the initial application foundation. After cloning, install dependencies and configure the environment:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure MySQL in `.env`, then run:

```bash
php artisan migrate
php artisan serve
```

API health endpoint: `GET /api/health`.

## API conventions

- JSON REST API under `/api`.
- Authenticated routes use Laravel Sanctum.
- Organization-owned resources must be scoped to the active organization.
- Authorization must be enforced server-side using policies or middleware; frontend role checks are only for presentation.

## Development notes

- Never commit `.env` or credentials.
- Add migrations for schema changes.
- Add feature tests for authentication, organization isolation, and authorization.
- Keep the Quasar frontend in a separate repository unless the project structure is intentionally changed.
