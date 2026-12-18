<?php

namespace App\\Http\\Middleware;

use App\\Models\\OrganizationSubscription;
use Closure;
use Illuminate\\Http\\Request;
use Symfony\\Component\\HttpFoundation\\Response;

class EnsureSubscriptionFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $organization = $request->attributes->get('activeOrganization');

        $subscription = OrganizationSubscription::where('organization_id', $organization->id)
            ->whereIn('status', ['ACTIVE', 'CANCELLED'])
            ->with(['plan', 'scheduledPlan'])
            ->latest('id')
            ->first();

        if (! $subscription || ! $subscription->hasAccess()) {
            return response()->json([
                'success' => false,
                'message' => 'An active organization subscription is required for this feature.',
                'data' => [
                    'feature' => $feature,
                    'subscription_status' => $subscription?->status ?? 'NONE',
                ],
            ], 403);
        }

        // A scheduled plan becomes the entitlement source at its effective date,
        // even if the subscription scheduler has not processed it yet.
        $plan = $subscription->scheduled_plan_id !== null
            && $subscription->change_effective_at !== null
            && $subscription->change_effective_at->lte(now())
                ? $subscription->scheduledPlan
                : $subscription->plan;

        $features = $plan?->features ?? [];

        // Supports both {"assessments": true} and ["assessments"] formats.
        $enabled = is_array($features)
            && (($features[$feature] ?? false) === true
                || in_array($feature, $features, true));

        if (! $enabled) {
            return response()->json([
                'success' => false,
                'message' => 'This feature is not included in your active subscription plan.',
                'data' => [
                    'feature' => $feature,
                    'subscription_status' => $subscription->status,
                ],
            ], 403);
        }

        return $next($request);
    }
}
