# Business Model and Product Module Blueprint

Status: Accepted product/business baseline; implementation alignment is tracked separately.
Branch: `monolit`
Repository: `ukik/laravel-lms`

## 1. Product positioning

The product is a **Universal Learning & Student Success Platform** delivered as B2B SaaS. Its purpose is to help learners build knowledge, practical skills, competencies, evidence of achievement, and readiness for either employment or further education.

The platform focuses on learning content and educational activities. It is not a School Management System, University ERP, education administration suite, or course marketplace.

The platform may serve schools, government education providers, private education organizations, tutoring centers (Bimbel), course/training providers, franchise networks, and higher-education institutions. The product does not need a separate application for each institution type.

## 2. Customer and organization model

Supported customer categories:

- **PRIVATE**: private schools, foundations, education companies, private education providers, and franchise operators.
- **GOVERNMENT**: public schools and government education providers.
- **INDIVIDUAL**: an individual owner/operator of a tutoring center (Bimbel), including a small or home-based Bimbel. This does not mean an individual learner or independent private tutor buying a personal learner subscription.

An individual may own an Organization and register a Bimbel location without first operating a franchise network or forming a PT. Applicable education licensing and legal requirements remain the operator's responsibility.

A franchise network is a supported operating model, not the foundation or a mandatory customer type. A franchisor may manage multiple locations and franchisees.

## 3. Organization, location, and license

The accepted commercial rule is:

**One operating education location = one platform license.**

Conceptual ownership:

```text
Platform
└── Organization (PRIVATE / GOVERNMENT / INDIVIDUAL)
    ├── Location A
    │   └── License A
    ├── Location B
    │   └── License B
    └── Location C
        └── License C
```

Rules:

- An Organization represents the legal/operational owner or education provider.
- A Location represents an operating school, campus/site, branch, or Bimbel location.
- Each operating education location requires its own license.
- A license is not shared concurrently by multiple locations.
- Each location's license carries its own plan and effective entitlements.
- A single organization may own multiple locations and licenses.
- Central/head-office network management does not itself consume an education-location license.
- License payment may be centrally paid by the organization/franchisor or paid by the relevant franchisee, without changing the one-location-one-license rule.
- A person operating a single Bimbel location can purchase that location's license directly.
- Expiry, suspension, or cancellation must not silently delete learning data. Retention, export, and access policy must be defined separately.

**Implementation alignment note:** the existing Billing implementation and older documents were built around one organization subscription. The location-license model is an accepted product decision, but must not be described as fully implemented until Core location ownership, license records, subscription association, quota scoping, provisioning, and migration compatibility have been audited and delivered.

## 4. Education segments and plans

Plans may be catalogued by education segment because learning content, activities, and feature needs vary. This is a product/package classification, not a different codebase or a separate billing engine.

Initial segments:

- PAUD / TK.
- SD / MI.
- SMP / MTs.
- SMA / MA / SMK.
- Higher education: universities, institutes, schools of higher learning, polytechnics, and academies.
- Bimbel / tutoring centers.
- Courses and non-formal training.
- General / multi-level education providers.

A location selects a suitable segment and plan tier (for example Free, Starter, Pro, or Unlimited). The plan remains general for all users in that location; there are no separate platform subscriptions for students, teachers, parents, or administrators.

Entitlements may distinguish user categories and module capabilities, for example student, teacher, parent/guardian, and administrator quotas. Superadmins may configure plan definitions and approved per-location overrides. Unlimited means no commercial quota for the relevant capability, subject to platform technical ceilings, fair-use controls, and security limits.

The segment catalog must remain configurable. Do not hard-code a separate billing implementation for every education level.

## 5. Platform revenue and organization financing

### 5.1 Platform SaaS revenue

The platform charges the customer for each licensed education location. Billing owns platform plans, licenses/subscriptions, invoices, payment records, entitlement resolution, and platform payment reconciliation.

The current payment baseline remains:
- IDR commercial currency.
- Midtrans through the platform's merchant account or manual transfer to platform bank accounts.
- Prepaid/manual renewal; automatic recurring charging is not implemented.
- Permanent zero-cost Free plan where offered.
- No customer-facing refund request or admin refund workflow.
- Cancellation stops the next renewal; paid access remains through the paid period end. Provider reversals/chargebacks remain reconciliation records subject to applicable law and provider requirements.

The location-license decision requires Billing to evolve from organization-level subscription association to location-level license/subscription association. A central payer may pay multiple location licenses in one consolidated payment/invoice flow, but payer identity and license ownership must remain distinct.

### 5.2 Organization-to-user financing

Each organization independently decides whether students or families pay fees, whether teachers receive subsidized access, whether sponsors fund learning, or whether the organization provides services free of charge.

This internal financing is not platform subscription Billing. An optional future Organization Finance capability may support it, but it is not required for the core learning product and must not be conflated with platform Billing.

There is no course marketplace, course seller, commission, escrow, wallet, payout, or course checkout in the product baseline.

## 6. Product scope: learning and student success

The platform represents learning activities and learner development, not complex institutional administration.

### Core learning capabilities

- Learning content: courses, lessons, modules, video, documents, and interactive resources.
- Learning activities: exercises, assignments, projects, practice, discussion, and collaboration.
- Assessment: quizzes, tests, rubrics, feedback, and evaluation.
- Attendance: simple attendance/participation records for learning activities.
- Certificates: course completion and achievement credentials.
- Progress tracking: learner progress and activity history.
- Reports: general learning activity and progress summaries.
- Social learning: community interaction and collaboration.
- Student portfolio: evidence of projects, work, and achievements.
- Competency development: skills and learning outcomes.
- Learning pathways: guided development toward further education or employment.

The learner journey is: discover → learn → participate → practice → evaluate → demonstrate achievement → build a portfolio → progress toward further education or work.

### Student success outcomes

Two broad outcomes guide content and activities:

1. **Career Path** — knowledge, practical skills, projects, portfolio evidence, and readiness for employment.
2. **Higher Education Path** — foundational knowledge, exam/selection preparation, study skills, and readiness for further education.

The platform supports these paths without claiming to guarantee employment, admission, or a particular outcome.

### Explicit non-goals

Do not expand the product into complex:
- Student admissions and registrar administration.
- Faculty, department, or program-study administration.
- KRS, KHS, academic transcripts, or university academic information systems.
- Payroll, HR, accounting, procurement, or inventory ERP.
- Government education administration workflows.

Simple attendance, certificates, reports, learning groups, and other general records are included only insofar as they represent educational activity.

## 7. Gamification and learner engagement

Gamification is a cross-module capability intended to encourage meaningful participation and make learner progress visible.

Conceptual components:

- XP (Experience Points): experience earned from validated learning activities and used for levels.
- Points: a separate reward balance; any redemption/reward program is optional and governed separately by the organization.
- Levels: progression derived from accumulated XP.
- Achievements / Badges: recognition for defined milestones or demonstrated accomplishments.
- Leaderboards: optional, scoped, privacy-aware comparisons; not mandatory for every learner or organization.

Potential XP sources include completing learning content, validated attendance, quizzes, assignments, projects, course completion, and meaningful community contribution. Values and eligibility are configurable reward rules, not hard-coded promises.

### Anti-manipulation requirements

All reward issuance must pass through a server-side Gamification Engine. Other modules must never update a learner's XP or Points balance directly.

Required design controls:
- Source-event validation: reward must reference a real, authorized activity in its owning module.
- Server-side reward calculation; never trust client-submitted reward amounts.
- Idempotency keys and unique source references to prevent duplicate rewards.
- Immutable XP and Points ledgers; do not edit or delete posted entries.
- Corrections use linked reversal/adjustment entries with actor, reason, and reference to the original entry.
- Atomic ledger and balance/projection updates.
- Audit trail for manual grants, reversals, rule changes, approvals, and administrative actions.
- Abuse detection and configurable frequency/velocity limits.
- Periodic reconciliation of displayed balances against ledger entries.
- Database permission separation, backups, and optionally external/hash-chained audit storage for stronger tamper evidence.

A hash chain alone does not protect against an administrator who can rewrite both data and hashes; independent storage/permissions are needed for stronger assurance.

## 8. Module responsibility map

### CORE
Canonical identity, authentication, organizations, organization types, locations, memberships, location context, provisioning, and shared account infrastructure. Core must distinguish Organization from Location.

### ACL
GLOBAL and ORGANIZATION authorization, roles, permissions, assignments, evaluation, and middleware/policy integration. Access must support the relevant organization/location scope without creating duplicate identity systems.

### BILLING
Plan catalog, location licenses, license/subscription lifecycle, orders, invoices, payments, payment gateway integration, platform payment review, entitlement resolution, quota enforcement contracts, and reconciliation. Billing must not own organization-to-user tuition/fee collection.

### LMS
Learning content, courses, lessons, learning activities, assessments, assignments, attendance, learning discussions/reviews/bookmarks, certificates, reports, and learning progress. LMS publishes validated activity events and consumes Billing entitlements.

### SOCIAL
Education community and social interaction. Social remains a separate module and must not become an administrative or monetization marketplace. Existing Web-only MVP scope remains distinct from future feed/messaging capabilities.

### GAMIFICATION
Activity event intake, reward rules, XP/Points engines, immutable ledgers, levels, achievements, optional leaderboards, anti-abuse controls, and audit trail.

### STUDENT DEVELOPMENT
Competency framework, learner portfolio, learning pathways, and career/further-education development experiences. Integrates with LMS and Gamification through explicit contracts.

### Optional future modules
- Organization Finance: internal organization-to-user financing.
- Franchise Management: franchisor/franchisee network and shared standards.

These optional modules must not become prerequisites for an individual Bimbel, school, or government education provider to use the core platform.

## 9. Architecture principles

- Keep the current Laravel modular monolith: one application, deployment, and database unless a separately approved reason changes this.
- API and Blade Web are delivery interfaces over shared module rules.
- Maintain module ownership and narrow contracts/events.
- Keep tenant/location isolation enforced server-side.
- Do not add complex academic administration merely because a customer is a university.
- Do not create separate applications or billing engines per education segment.
- Do not claim a target capability is implemented until code, authorization, lifecycle, UI/API behavior, and verification support that claim.
- Preserve legacy data and compatibility during migration; do not use destructive migrations to force the new model.

## 10. Implementation alignment and next audits

The business/product decisions above are accepted. They are not a statement that all corresponding code exists.

Required implementation audits, in order:

1. Core Organization/Location model, organization types, location ownership, and tenant context.
2. Billing migration from organization subscription to one license per operating location, including consolidated payer support and backward-compatible subscription history.
3. Entitlement catalog and enforcement scopes: platform-wide, location-wide, and module-specific quotas/features.
4. LMS/Social activity contracts and the actual Student Success product scope.
5. Gamification event validation, idempotency, ledger immutability, reversals, audit, and anti-abuse.
6. Student Development competency, portfolio, and pathway contracts.
7. Documentation/API/UI parity and security review.

Unit tests and localhost validation remain paused under the current project direction. Do not claim production readiness from static documentation or smoke checks alone.
