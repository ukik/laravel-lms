<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\OrganizationSubscription;

class SubscriptionEntitlementService
{
    public function plan(OrganizationSubscription $subscription)
    {
        $subscription->loadMissing(['plan', 'scheduledPlan']);

        if ($subscription->scheduled_plan_id !== null
            && $subscription->change_effective_at !== null
            && $subscription->change_effective_at->lte(now())
            && $subscription->scheduledPlan) {
            return $subscription->scheduledPlan;
        }

        return $subscription->plan;
    }

    public function features(OrganizationSubscription $subscription): array
    {
        $features = $this->plan($subscription)?->features ?? [];
        $features = is_array($features) ? $features : [];
        $features = array_intersect_key($features, array_flip(SubscriptionEntitlementCatalog::FEATURES));

        foreach (($subscription->feature_overrides ?? []) as $key => $enabled) {
            if (in_array($key, SubscriptionEntitlementCatalog::FEATURES, true)) {
                $features[$key] = (bool) $enabled;
            }
        }

        return $features;
    }

    public function limits(OrganizationSubscription $subscription): array
    {
        $plan = $this->plan($subscription);
        $limits = is_array($plan?->limits) ? $plan->limits : [];

        // Keep compatibility with the original fixed quota columns.
        foreach (['max_members', 'max_courses'] as $key) {
            if (! array_key_exists($key, $limits) && $plan?->{$key} !== null) {
                $limits[$key] = (int) $plan->{$key};
            }
        }

        $limits = array_intersect_key($limits, array_flip(SubscriptionEntitlementCatalog::LIMITS));

        foreach (($subscription->limit_overrides ?? []) as $key => $value) {
            if (in_array($key, SubscriptionEntitlementCatalog::LIMITS, true)) {
                $limits[$key] = $value === null ? null : (int) $value;
            }
        }

        return $limits;
    }

    public function featureEnabled(OrganizationSubscription $subscription, string $feature): bool
    {
        $features = $this->features($subscription);

        return ($features[$feature] ?? false) === true
            || in_array($feature, $features, true);
    }

    public function limit(OrganizationSubscription $subscription, string $key): ?int
    {
        $limits = $this->limits($subscription);
        return array_key_exists($key, $limits) && $limits[$key] !== null
            ? (int) $limits[$key]
            : null;
    }
}
