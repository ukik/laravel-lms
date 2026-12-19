<?php

namespace App\Modules\LMS\Http\Middleware;

use App\Modules\LMS\Models\OrganizationSubscription;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebSubscriptionFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $organization = $request->attributes->get('activeOrganization');

        $subscription = $request->attributes->has('activeOrganizationSubscription')
            ? $request->attributes->get('activeOrganizationSubscription')
            : OrganizationSubscription::where('organization_id', $organization->id)
                ->whereIn('status', ['ACTIVE', 'CANCELLED'])
                ->latest('id')
                ->first();

        $subscription?->loadMissing(['plan', 'scheduledPlan']);

        if (! $subscription || ! $subscription->hasAccess()) {
            return redirect()->route('web.billing.index')
                ->with('warning', 'An active organization subscription is required for this feature.');
        }

        $plan = $subscription->scheduled_plan_id !== null
            && $subscription->change_effective_at !== null
            && $subscription->change_effective_at->lte(now())
                ? $subscription->scheduledPlan
                : $subscription->plan;

        $features = $plan?->features ?? [];
        $enabled = is_array($features)
            && (($features[$feature] ?? false) === true || in_array($feature, $features, true));

        if (! $enabled) {
            return redirect()->route('web.billing.index')
                ->with('warning', 'Fitur ini tidak termasuk dalam paket langganan organisasi Anda.');
        }

        return $next($request);
    }
}
