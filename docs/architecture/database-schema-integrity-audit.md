# Database Schema and Migration Integrity Audit

Status: Static schema review completed; runtime migration smoke check previously passed  
Branch: `monolit`  
Audited baseline: `718f449d7feaed0e8a7c7146e343768798894807`  
Scope: 50 migration files under `database/migrations`, covering Core, ACL, LMS, Social, and shared Laravel infrastructure.

## 1. Executive summary

The migration history is sequentially named and the audited baseline has a successful GitHub Actions migration smoke check. Core identity and organization references, LMS resource relations, ACL scope changes, and Social friendship uniqueness have explicit foreign keys or unique/index constraints in the schema.

The main remaining integrity risk is tenant consistency. A number of tables carry an `organization_id` plus references to other organization-owned records, but their foreign keys validate only the referenced row ID, not that both rows belong to the same organization. The application must continue enforcing this invariant in every write path. A future database-hardening migration can add composite unique keys and composite foreign keys after existing data is audited and cleaned.

No broad schema rewrite was applied in this pass. Composite constraints added without data profiling could fail on existing production data or require database-specific migration handling.

## 2. Core and identity

### Existing protections

- `users.email` and `organizations.slug` are unique.
- `organization_user` has cascading foreign keys to users and organizations and a unique `(organization_id, user_id)` membership pair.
- Membership lookup index `(user_id, status)` is present.
- Organization-owned courses have cascading organization FK, unique `(organization_id, slug)`, and organization/status index.
- Course creator references are nullable and use `nullOnDelete`, preserving the course if the creator account is removed.

### Review note

Canonical user and organization ownership remains shared across modules, as intended. Module-owned tables reference these canonical IDs; they do not create duplicate identity tables.

## 3. ACL

### Existing protections

- Role-permission pivots use cascading foreign keys.
- Organization roles have unique `(organization_id, name)`.
- Global scope migration makes `roles.organization_id` nullable and adds explicit scope.
- Global assignments use foreign keys to users and roles.
- Migration 047 adds a generated global-name key with a unique constraint to enforce global role-name uniqueness despite nullable organization IDs.
- Scope/name and organization/scope/name uniqueness constraints are represented in the migration history.

### Review note

The ACL migration is the most database-engine-sensitive part of this history. It uses `change()`, generated-column uniqueness, and constraint replacement. The current GitHub migration smoke check is evidence for its configured CI database only; it is not proof of compatibility with every supported MySQL/MariaDB version or an already populated production database.

Before deployment to an existing database, verify the actual DB engine/version and inspect duplicate role names, null scope values, and orphaned role-permission/global assignment rows.

## 4. LMS academic and learning data

### Existing protections

- Course lessons cascade with their course and are unique by `(course_id, slug)`.
- Academic years are unique by organization/name; terms are unique by academic year/name and sequence.
- School structure tables use organization-scoped code uniqueness and relevant lookup indexes.
- Teacher assignments, student enrollments, and guardian relationships have foreign keys and composite uniqueness intended to prevent duplicate assignment/enrollment pairs.
- Course enrollments are unique by course/user; lesson progress is unique by enrollment/lesson.
- Assessment attempts are unique by assessment/user/attempt number; answers are unique by attempt/question.
- Assignment submissions are unique by assignment/user.
- Attendance records are unique by session/student.
- Announcement reads are unique by announcement/user.
- Certificates are unique by enrollment and certificate number; verification codes are unique.
- Video assets enforce one asset per lesson.
- Discussion replies, reviews, reactions, and reports have supporting foreign keys and lookup/uniqueness indexes.

### Tenant consistency gap

Several rows contain an organization ID while also referencing organization-owned rows through independent foreign keys. Examples include:

- teacher assignments: organization, academic year, academic term, subject, classroom;
- student enrollments and guardians: organization plus academic year/classroom/user references;
- assessments, attempts, assignments, submissions, attendance, announcements;
- course enrollments, bookmarks, reactions, reviews, discussions, and discussion reports.

The current single-column foreign keys prove that referenced rows exist. They do not, by themselves, prove that the referenced course/classroom/subject/year belongs to the same organization ID stored on the child row.

This is a database-level defense-in-depth gap, not proof of an exploitable application bug. Application-level organization scoping remains required and must be checked on every write path.

Recommended future hardening pattern: add unique parent keys such as `(organization_id, id)` where needed, then add composite child foreign keys that include `organization_id`. Before doing so, run orphan/cross-organization data diagnostics and plan constraint names and rollback behavior.

## 5. Social

### Existing protections

- Friendship pair key is unique.
- Requester/addressee pair is unique.
- Blocker/blocked pair is unique.
- Social settings enforce one row per user.
- User references cascade on account deletion.

### Review note

The schema does not itself prohibit a user from blocking themselves or enforce canonical ordering of the friendship pair. Those invariants are currently enforced by Social application logic and deterministic pair-lock handling. A future check constraint can add defense in depth if the target database versions support the required syntax consistently.

## 6. Nullable unique constraints

Some unique indexes include nullable columns, including bookmarks and other optional relation fields. SQL databases generally permit multiple rows where a unique-key component is NULL, so a unique index alone may not prevent duplicates for every nullable combination.

For bookmarks, the schema uses separate unique indexes for `(user_id, course_id)` and `(user_id, lesson_id)`, while each target ID is nullable. Application validation must ensure exactly one target is set and that the target belongs to the stated organization. Consider a database check constraint for exactly-one-target, plus composite organization-aware foreign keys, after confirming the database engine/version.

Discussion report open-target uniqueness uses an explicit key column and should be checked for consistent generation and clearing when report status changes. The unique index is only as reliable as the application-maintained key.

## 7. Delete behavior and historical records

The schema uses a deliberate mix of:

- `cascadeOnDelete` for dependent learning rows, pivots, notifications/read records, and Social relationships;
- `restrictOnDelete` for academic references and subscription plans where deletion could invalidate historical/business records;
- `nullOnDelete` for optional actor/creator/reviewer references where the owned record should survive.

This is generally coherent. Before any production destructive migration, confirm that cascade paths do not remove required financial/audit history. In particular, payment/order/subscription and activity-log retention should be considered as a business policy, not only a foreign-key choice.

## 8. Migration history and compatibility

- 50 migration files are present in the audited tree.
- Migration names are timestamp-ordered from the initial schema through subscription lifecycle snapshots.
- ACL global-scope migration replaces earlier uniqueness/foreign-key definitions; rollback needs to account for global rows before making organization_id non-null again.
- Subscription lifecycle and entitlement migrations add nullable/defaulted fields, which is safer for existing rows, but data backfill/default semantics should still be verified on a production-like copy.
- Migration smoke checks passed on the configured CI database in GitHub Actions run #992 for the previous integration-audit commit.

The audit did not execute migrations against the user's production database and did not run a schema-diff tool against a live database.

## 9. Recommended remediation order

1. **Tenant consistency diagnostics:** identify rows where child organization_id differs from referenced parent organization_id. Do this before adding constraints.
2. **Bookmark invariant:** enforce exactly one of course_id/lesson_id and organization consistency.
3. **Academic tenant composite keys:** add composite organization-aware constraints for teacher assignments, student enrollments, guardians, attendance, and classroom/subject/year references.
4. **Learning tenant composite keys:** add organization-aware constraints to assessments, assignments, enrollments, discussions, reviews, reactions, reports, and related child tables.
5. **Database compatibility:** verify generated-column uniqueness, `change()`, check constraints, and composite foreign keys against the exact production engine/version.
6. **Delete/retention review:** explicitly approve cascade behavior for financial, certificate, and audit records.
7. **Runtime verification:** run migrations on a production-like copy and inspect `information_schema` / equivalent for actual indexes and foreign keys. Unit tests remain paused unless resumed by the project owner.

## 10. Tenant diagnostics artifact

A read-only SQL diagnostic script is available at `docs/architecture/tenant-consistency-diagnostics.sql`. It checks organization mismatches across academic structure, teacher/student relationships, course enrollments, assessments/attempts/answers, assignments/submissions, attendance, bookmarks, discussions, reviews, reports, and polymorphic content reactions. It also flags malformed bookmark targets, discussion report reply relationships, missing reaction targets, and unsupported reaction morph types.

The script has been authored from the migration-defined table and column names. It has **not** been executed against a live or production database in this task. Result rows are candidates for manual reconciliation, not automatic repair instructions. The script deliberately contains SELECT statements only.

The diagnostic script currently contains 31 read-only checks, including user-to-organization membership candidates for academic assignments/enrollments, discussions/replies, reactions, announcement reads, and polymorphic reaction target checks. Reaction targets are limited by the current Web/API write paths to lessons, discussions, and discussion replies. Because polymorphic references cannot be protected by a conventional foreign key across multiple target tables, the added checks flag unknown morph types, missing targets, and cross-organization targets. Any historical/legacy morph type must be reviewed before it is classified as invalid.

## 11. Conclusion

The current schema has a substantial baseline of foreign keys, unique constraints, and indexes, and the migration smoke check passed on the configured CI database. The most important remaining improvement is stronger database-enforced tenant consistency across related organization-owned records, followed by nullable-target constraints and production-engine compatibility verification.

This audit is static. It does not certify production data integrity or replace a database backup, pre-deployment data diagnostics, and migration rehearsal.
