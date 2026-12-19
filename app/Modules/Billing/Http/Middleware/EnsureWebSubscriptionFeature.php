<?php

namespace App\Modules\Billing\Http\Middleware;

use App\Modules\Billing\Models\OrganizationSubscription;
use App\Modules\Billing\Services\SubscriptionEntitlementService;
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
                ->with(['plan', 'scheduledPlan'])
                ->latest('id')
                ->first();

        if (! $subscription || ! $subscription->hasAccess()) {
            return redirect()->route('web.billing.index')
                ->with('warning', 'An active organization subscription is required for this feature.');
        }

        if (! app(SubscriptionEntitlementService::class)->featureEnabled($subscription, $feature)) {
            return redirect()->route('web.billing.index')
                ->with('warning', 'Fitur ini tidak termasuk dalam paket langganan organisasi Anda.');
        }

        return $next($request);
    }
}
