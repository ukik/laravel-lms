<?php

namespace App\Modules\Billing\Services;

use App\Models\Organization;
use App\Modules\Billing\Models\OrganizationSubscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;

class OrganizationSubscriptionResolver
{
    /**
     * Resolve subscription expiry and scheduled changes lazily, without cron.
     * Normal active requests do not acquire a write lock.
     */
    public function current(Organization $organization): ?OrganizationSubscription
    {
        $subscription = $this->latest($organization->id);

        if ($subscription?->status === 'SUSPENDED') {
            return $subscription;
        }

        $scheduledChangeDue = $subscription
            && $subscription->status === 'ACTIVE'
            && $subscription->scheduled_plan_id !== null
            && $subscription->change_effective_at !== null
            && $subscription->change_effective_at->lte(now());

        if ($subscription
            && in_array($subscription->status, ['ACTIVE', 'CANCELLED'], true)
            && $subscription->hasAccess()
            && ! $scheduledChangeDue) {
            return $subscription;
        }

        return DB::transaction(function () use ($organization): ?OrganizationSubscription {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();

            $subscription = $this->latest($organization->id, true);

            if ($subscription?->status === 'SUSPENDED') {
                return $subscription;
            }

            if ($subscription
                && $subscription->status === 'ACTIVE'
                && $subscription->scheduled_plan_id !== null
                && $subscription->change_effective_at !== null
                && $subscription->change_effective_at->lte(now())
                && $subscription->scheduledPlan) {
                $plan = $subscription->scheduledPlan;
                $effectiveAt = $subscription->change_effective_at->copy();

                $subscription->update([
                    'subscription_plan_id' => $plan->id,
                    'starts_at' => $effectiveAt,
                    'ends_at' => $plan->is_permanent
                        ? null
                        : $effectiveAt->copy()->addDays($subscription->scheduled_billing_interval_days ?? $plan->billing_interval_days),
                    'scheduled_plan_id' => null,
                    'change_effective_at' => null,
                    'scheduled_billing_interval_days' => null,
                ]);

                $subscription->refresh()->load(['plan', 'scheduledPlan']);
            }

            if ($subscription
                && in_array($subscription->status, ['ACTIVE', 'CANCELLED'], true)
                && $subscription->hasAccess()) {
                return $subscription;
            }

            if ($subscription && in_array($subscription->status, ['ACTIVE', 'CANCELLED'], true)) {
                $subscription->update(['status' => 'EXPIRED']);
            }

            $freePlan = SubscriptionPlan::where('slug', 'free')
                ->where('is_permanent', true)
                ->first();

            if (! $freePlan) {
                return $subscription?->fresh(['plan', 'scheduledPlan']);
            }

            if ($subscription?->plan?->is_permanent && $subscription->status === 'ACTIVE') {
                return $subscription->fresh(['plan', 'scheduledPlan']);
            }

            return OrganizationSubscription::create([
                'organization_id' => $organization->id,
                'subscription_plan_id' => $freePlan->id,
                'status' => 'ACTIVE',
                'starts_at' => now(),
                'ends_at' => null,
            ])->load(['plan', 'scheduledPlan']);
        });
    }

    private function latest(int $organizationId, bool $lock = false): ?OrganizationSubscription
    {
        $query = OrganizationSubscription::where('organization_id', $organizationId)
            ->with(['plan', 'scheduledPlan'])
            ->latest('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }
}
