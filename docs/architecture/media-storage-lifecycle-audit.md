# Media and Storage Lifecycle Audit

Date: 2026-12-20
Branch: `monolit`

## Scope

Static review of the principal LMS Web/API upload, download, video playback, deletion, and subscription quota paths. This is not a runtime penetration test, infrastructure storage test, or proof that no alternate write path exists elsewhere in the repository.

## Findings and remediation

1. **Organization isolation**
   - Course and lesson upload paths resolve the course inside the active organization and resolve the lesson through that course.
   - Assignment submission uploads resolve the assignment inside the active organization and the submission through that assignment; the learner may attach files only to their own submission.
   - Attachment download/delete queries are constrained by the active organization's `organization_id`.
   - Video assets are selected by both organization and lesson. Signed playback re-checks the organization's active status, active membership, subscription entitlement, course publication, and current course access before serving the file.

2. **Authorization**
   - Lesson attachments require course update authorization on upload and course-view permission or eligible learner access on download.
   - Assignment submission attachments are restricted to the submission owner for upload/download, with course managers able to review/download.
   - Video upload requires lesson management permission and course update authorization. Playback requires an eligible course manager, enrolled learner, or preview access.
   - Teacher playback checks canonical organization role identity and active teacher assignment rather than relying on legacy role text.

3. **Upload validation and quota**
   - Attachment uploads accept the configured document/archive/image MIME allowlist and have a 10 MB platform ceiling.
   - Owned video uploads accept MP4/WebM and have a 1 GB platform ceiling.
   - Subscription size, count, and aggregate storage limits are checked while holding an organization row lock. Video replacement excludes the replaced asset from projected count and storage usage.
   - **Fixed in this audit:** Web and API attachment/video upload handlers now verify that `storeAs()` returned a successful path before creating database metadata. A failed storage write therefore cannot proceed to metadata creation.

4. **Private playback and download**
   - Attachments are stored on the `local` disk and delivered through authorized controller downloads, not direct public storage URLs.
   - Video playback uses a temporary signed URL with a 30-minute expiry. The signed URL is a bearer credential while valid; the playback endpoint also revalidates membership, organization, subscription feature, publication, and enrollment/preview access.
   - The stream response sets private/no-store cache headers and `X-Content-Type-Options: nosniff`.

5. **Deletion and replacement**
   - Attachment deletion commits metadata removal before attempting physical file deletion.
   - Owned-video deletion removes the asset row and clears lesson metadata in one database transaction, then deletes the physical file.
   - Video replacement commits the new asset and lesson metadata before deleting the previous file.

## Remaining operational risks

- Physical deletion occurs after database commit. If storage deletion fails, the database no longer references the old file and an orphan can remain. A scheduled/manual orphan reconciliation process is still required for operational completeness.
- Quota usage is calculated from database metadata. Files placed outside application upload flows, or orphaned files, are not counted until reconciled.
- Upload writes the file before the quota/database transaction. Compensating cleanup removes the new file when the transaction fails; this is not a distributed transaction.
- Video duration is client-supplied and is not independently probed, so duration is not a hard-enforced quota.
- Temporary signed video URLs can be shared by anyone who obtains the URL until expiry. The current 30-minute lifetime is a deliberate bearer-link tradeoff; reducing it may interfere with long playback sessions and seeking.
- Review did not execute storage outage tests, cross-tenant attack tests, concurrent upload tests, or automated tests. Unit tests remain paused/not run.
- The repository's deployment storage configuration, web-server access rules, backup/restore behavior, and production filesystem permissions were not runtime-verified in this static review.

## Release status

The inspected primary Web/API media paths have organization-scoped access checks, server-side MIME validation, quota checks, and transactional metadata handling. The storage-write failure guard was added in this audit. Do not describe media/storage as fully production-certified until automated authorization/concurrency tests and operational orphan cleanup, backup/restore, and production storage configuration checks are completed.
