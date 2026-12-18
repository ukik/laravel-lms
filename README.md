# Laravel LMS

Multi-organization Learning Management System (LMS) API built with Laravel 13.

## Project direction

- **Product:** School-oriented LMS for schools, institutions, and learning providers.
- **Architecture:** Shared database with organization-scoped records.
- **Business model:** Hybrid access (free and paid learning content).
- **Frontend:** Quasar + Vue 3 (separate application).
- **Backend:** Laravel REST API.

## Requirements

- PHP 8.3+
- Composer 2
- MySQL 8+
- Redis (recommended for production)

Laravel does not publish a separate LTS release track. This project targets Laravel 13 and follows its official support window.

## Quick start

```bash
git clone https://github.com/ukik/laravel-lms.git
cd laravel-lms
composer install
cp .env.example .env
php artisan key:generate
```

Configure database credentials in `.env`, then:

```bash
php artisan migrate
php artisan serve
```

Health check: `GET http://127.0.0.1:8000/api/health`.

## Initial foundation

- Laravel 13 API bootstrap
- Sanctum dependency for API authentication
- Multi-organization users and memberships
- Organization-owned courses and lessons
- Architecture and implementation roadmap

## Important

This repository is the application foundation, not a finished LMS. Authentication endpoints, organization authorization, academic management, assessments, payments, and frontend integration are developed in subsequent phases.

See [Architecture](docs/ARCHITECTURE.md) and [Roadmap](docs/ROADMAP.md).