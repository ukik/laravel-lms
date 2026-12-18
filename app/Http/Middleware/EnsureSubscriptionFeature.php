<?php

namespace App\Http\Middleware;

use App\Models\OrganizationSubscription;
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
            ->with('plan')
            ->latest('id')
            ->first();

        $features = $subscription?->plan?->features ?? [];

        // Supports both {"assessments": true} and ["assessments"] formats.
        $enabled = is_array($features)
            && (($features[$feature] ?? false) === true
                || in_array($feature, $features, true));

        if (! $subscription || ! $subscription->hasAccess() || ! $enabled) {
            return response()->json([
                'success' => false,
                'message' => 'This feature is not included in your active subscription plan.',
                'data' => [
                    'feature' => $feature,
                    'subscription_status' => $subscription?->status ?? 'NONE',
                ],
            ], 403);
        }

        return $next($request);
    }
}
