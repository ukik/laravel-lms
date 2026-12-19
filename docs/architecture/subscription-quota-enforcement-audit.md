# Subscription Quota Enforcement Audit

Date: 2026-12-19
Branch: `monolit`

## Scope

Static review of the subscription quota resolver/service and the known LMS Web/API resource paths for organization members, courses, attachments, and owned videos. This is not a runtime penetration test or a complete repository-wide proof that no alternate write path exists.

## Enforcement map

| Resource | Web path | API path | Shared enforcement |
| --- | --- | --- | --- |
| Active organization members | Core organization member management | Core organization member management | `SubscriptionLimitService::ensureCanAddMember` |
| Courses | LMS CourseController::store | LMS API CourseController::store | `SubscriptionLimitService::ensureCanCreateCourse` |
| Lesson attachments | CourseAssetController | AttachmentController | `ensureCanUploadAttachment` |
| Assignment submission attachments | CourseAssetController | AttachmentController | `ensureCanUploadAttachment` |
| Owned lesson video | CourseAssetController | VideoController | `ensureCanUploadVideo` |

The member and course creation paths serialize quota checks using an organization row lock. Attachment and video upload paths also lock the organization before counting usage and writing metadata. Video replacement excludes the replaced asset from projected storage and asset counts.

## Confirmed remediation in this audit

1. Signed video playback previously inferred TEACHER status from the legacy `organization_user.role` text. It now resolves the membership's role by `role_id`, organization ID, and ORGANIZATION scope before checking `course.view` and teacher assignment. This aligns signed playback with canonical ACL role identity.
2. Web and API attachment deletion now commit metadata deletion before attempting physical file deletion. This avoids a database row continuing to reference a file already deleted from storage if the database operation fails. A failed physical deletion can leave an orphaned file and should be handled by operational cleanup.
3. Web owned-video deletion now deletes the asset row and clears lesson video metadata in one database transaction, then removes the physical file after commit.

## Quota semantics

- `max_members`: counts ACTIVE organization memberships.
- `max_courses`: counts all organization courses, including drafts and archived records.
- `max_attachment_size_mb` and `max_video_size_mb`: per-file byte checks.
- `max_attachments`, `max_video_assets`, and `max_media_files`: record counts.
- `max_storage_mb`: sums attachment and video asset size metadata.
- Missing or null limits resolve as unlimited.
- Platform ceilings remain independent of plan limits: 10 MB per attachment and 1 GB per owned video.

## Known limitations / follow-up

- Storage usage is metadata-based. Files manually placed in storage or orphaned after an infrastructure failure are not included until reconciled.
- Physical file deletion happens after database commit. A failed storage deletion can leave an orphan; a scheduled/manual orphan cleanup is a future operational improvement.
- Upload currently writes the temporary file before quota validation; on a quota or database failure the catch block deletes that new file. This is compensating cleanup, not a distributed transaction.
- Video duration is not a hard quota because duration is client-supplied and not independently probed server-side.
- This review inspected the principal Web/API controllers and routes but did not prove absence of every alternate direct model/storage write in the entire repository.
- Unit tests, integration tests, concurrency tests, and negative-path authorization tests remain paused/not run.

## Release status

Quota enforcement is implemented for the listed paths and the confirmed lifecycle/ACL issues above are remediated. Do not describe the module as fully security-certified until automated tests cover concurrent uploads/member/course creation, cross-tenant identifiers, storage failures, and quota boundary cases.
