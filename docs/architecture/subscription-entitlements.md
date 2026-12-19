# Subscription Plans and Entitlements

## Current implementation model

The current codebase still provisions and resolves subscriptions at organization scope. This is the legacy implementation baseline, not the final product decision.

## Accepted target model: one location = one license

- Each operating education location must have one license.
- Each location license carries its own plan, subscription lifecycle, and effective entitlements.
- One organization may own multiple licensed locations.
- A central organization/franchisor may pay for multiple location licenses through consolidated billing, while each license remains associated with its own location and quota scope.
- The platform's central/network management access does not itself consume an operating education-location license.
- A single individual-owned Bimbel location may purchase its license directly.
- Plan segments may include PAUD/TK, SD/MI, SMP/MTs, SMA/MA/SMK, higher education, Bimbel/course/training, and general/multi-level providers. These are catalog classifications, not separate billing engines.
- Plans remain general for all roles in a location. Quotas may distinguish student, teacher, parent/guardian, and administrator categories.

The location-license target is not yet represented as fully implemented by this document. Core Location ownership, Billing license records, migration compatibility, consolidated payer flows, and per-location quota enforcement must be audited and implemented before claiming completion.

## Current Free/paid lifecycle behavior

- Each organization currently receives the Free plan during provisioning.
- Free is zero-cost, permanent, and has no ends_at value.
- Paid plans use billing_interval_days and expire normally.
- Expiry and scheduled plan changes are resolved lazily on application requests. When a paid plan expires, the resolver marks it EXPIRED and creates a permanent Free subscription without deleting organization data.
- Upgrading from Free to a paid plan updates the current Free subscription row rather than leaving two active subscriptions.
- Normal active requests do not acquire a subscription write lock. A row lock is acquired only when a subscription transition or fallback must be applied.

## Configuration

Superadmins can manage plans in the Blade UI at /platform/plans and through the authenticated API:

- GET /api/admin/subscription-plans
- POST /api/admin/subscription-plans
- PATCH /api/admin/subscription-plans/{plan}
- PATCH /api/admin/subscription-plans/subscriptions/{subscription}/overrides

Plan fields include price, currency, billing interval, feature flags, and JSON quota definitions. The current payment configuration is IDR-only. The Free plan slug is reserved: it is always active, zero-cost, and permanent.

Supported entitlement keys are centralized in `SubscriptionEntitlementCatalog`. Both Web and API plan administration and organization overrides reject unknown feature/quota keys. The resolver also excludes unsupported legacy keys from effective entitlement output. This prevents a JSON setting from being mistaken for an enforced product capability.

Organization-specific overrides are stored on the subscription row:
- limit_overrides overrides plan quota values.
- feature_overrides overrides individual feature flags.

Resolution order is organization override first, then plan configuration. A null or missing quota means unlimited.

The organization subscription API returns effective features and limits under entitlements so API and Blade consumers can use the same resolved values.

## Supported feature keys

- `assessments`
- `attendance`
- `announcements`
- `video_streaming`
- `certificates`
- `reports`

These keys are consumed by the shared Web/API subscription feature middleware. New feature keys must be added to the catalog and connected to the owning module's enforcement before they can be sold as plan capabilities.

## Current enforced quota keys

The following are the legacy/current organization-scoped quota keys. They must not be silently described as location-scoped until the location-license migration is complete.

| Key | Meaning | Enforcement |
| --- | --- | --- |
| max_members | Active organization members | Member invitation/assignment paths |
| max_courses | Organization course count | Course creation |
| max_storage_mb | Combined attachment + owned-video storage | Every attachment/video upload |
| max_attachment_size_mb | Maximum single attachment size | Attachment uploads |
| max_attachments | Number of attachment records | Attachment uploads |
| max_video_size_mb | Maximum single owned-video size | Video uploads |
| max_video_assets | Number of owned-video assets | Video uploads |
| max_media_files | Combined attachment + owned-video asset count | Attachment/video uploads |

Storage is calculated from the size metadata stored in attachments and video_assets. Replacing an existing video subtracts the replaced asset from the projected usage and does not increase the video/media asset count. Upload checks and metadata writes are serialized with an organization row lock so concurrent uploads cannot both pass against the same remaining quota.

Platform upload ceilings still apply independently: attachments are capped at 10 MB and owned videos at 1 GB by request validation. A plan quota can make these ceilings lower, but cannot raise the platform ceiling.

Video duration is not treated as a hard quota because the current upload flow accepts a client-supplied duration value and does not independently inspect media metadata. A duration limit should only be introduced after trusted server-side media probing exists.

## Deployment

1. Run php artisan migrate --force.
2. Run php artisan db:seed --class=FreeSubscriptionPlanSeeder --force to create the permanent Free plan and backfill organizations that do not yet have a subscription. Existing valid or suspended subscriptions are preserved.
3. Run php artisan db:seed --class=UnlimitedSubscriptionPlanSeeder --force to create/update the Unlimited plan entitlement definition. All supported quota keys are seeded as null (unlimited). The plan is initially inactive with a zero placeholder price; Superadmin must configure its actual price and activate it in /platform/plans before checkout is available. Rerunning the seeder preserves the configured name, price, billing interval, and active state while restoring Unlimited entitlements.
4. No Laravel Scheduler or cron is required for subscription expiry, scheduled plan changes, or Free fallback. These are resolved on demand when an organization makes a request. The subscriptions:process command remains available for manual maintenance, including pending order cleanup.

## Target entitlement taxonomy

The future catalog should distinguish three scopes rather than treating every quota as organization-wide:

- **Platform-wide:** platform technical ceilings, abuse controls, and shared infrastructure limits.
- **Location-wide:** user-category quotas and total resources belonging to one licensed location.
- **Module-specific:** LMS learning content/activity quotas, Social capabilities, storage/media quotas, and future Student Development capabilities.

Candidate namespaced keys include `platform.modules.lms`, `platform.modules.social`, `platform.max_members`, `lms.max_courses`, `lms.max_attachments`, `lms.max_video_assets`, `social.*`, and future `student_development.*`. These are design candidates only; do not expose them as supported API keys or seed them until the catalog and enforcement paths are implemented. Existing legacy keys must remain compatible during migration.

## Security and operational notes

- Plan administration and organization overrides are SUPERADMIN-only in both interfaces.
- The Web interface uses session authentication; API routes use Sanctum authentication.
- Web and API attachment/video upload paths share the same quota service.
- Unit/integration tests and negative authorization tests have not been run as part of this change. CI smoke checks are still required before release.
