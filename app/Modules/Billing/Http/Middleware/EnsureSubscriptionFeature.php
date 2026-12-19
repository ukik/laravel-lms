<?php

namespace App\Modules\Billing\Http\Middleware;

use App\Modules\Billing\Models\OrganizationSubscription;
use App\Modules\Billing\Services\SubscriptionEntitlementService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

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
                    'subscription_status' => $subscription?->effective_status ?? 'NONE',
                ],
            ], 403);
        }

        if (! app(SubscriptionEntitlementService::class)->featureEnabled($subscription, $feature)) {
            return response()->json([
                'success' => false,
                'message' => 'This feature is not included in your active subscription plan.',
                'data' => [
                    'feature' => $feature,
                    'subscription_status' => $subscription->effective_status,
                ],
            ], 403);
        }

        return $next($request);
    }
}
