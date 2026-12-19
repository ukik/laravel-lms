# Subscription Plans and Entitlements

## Model

- Each organization receives the Free plan during provisioning.
- Free is zero-cost, permanent, and has no ends_at value.
- Paid plans use billing_interval_days and expire normally.
- When a paid subscription expires, subscriptions:process creates a new permanent Free subscription. Organization content and activity are retained.
- Upgrading from Free to a paid plan updates the current Free subscription row rather than leaving two active subscriptions.

## Configuration

Superadmins can manage plans in the Blade UI at /platform/plans and through the authenticated API:

- GET /api/admin/subscription-plans
- POST /api/admin/subscription-plans
- PATCH /api/admin/subscription-plans/{plan}
- PATCH /api/admin/subscription-plans/subscriptions/{subscription}/overrides

Plan fields include price, currency, billing interval, feature flags, and JSON quota definitions. The Free plan slug is reserved: it is always active, zero-cost, and permanent.

Organization-specific overrides are stored on the subscription row:
- limit_overrides overrides plan quota values.
- feature_overrides overrides individual feature flags.

Resolution order is organization override first, then plan configuration. A null quota means unlimited.

The organization subscription API returns effective features and limits under entitlements so API and Blade consumers can use the same resolved values.

## Currently enforced entitlements

- Feature middleware resolves effective feature configuration for assessments, attendance, announcements, video streaming, certificates, and reports in both API and Web.
- Existing quota enforcement is wired for max_members and max_courses through SubscriptionLimitService.
- Additional JSON quota keys can be configured and returned, but must be connected to the corresponding resource usage counter and write path before they enforce a hard limit. Do not advertise a quota as enforced until that integration exists.

## Deployment

1. Run php artisan migrate --force.
2. Run php artisan db:seed --class=FreeSubscriptionPlanSeeder --force to create the permanent Free plan and backfill organizations that have no subscription yet. Existing subscriptions are preserved.
3. Ensure Laravel Scheduler runs every minute. The app schedules subscriptions:process every minute to apply plan changes, expire paid plans, and fall back to Free.

## Security and operational notes

- Plan administration and organization overrides are SUPERADMIN-only in both interfaces.
- The Web interface uses session authentication; API routes use Sanctum authentication.
- Unit/integration tests and negative authorization tests have not been run as part of this change. CI smoke checks are still required before release.