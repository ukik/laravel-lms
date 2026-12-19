<?php

namespace App\Modules\LMS\Http\Middleware;

use App\Modules\LMS\Models\OrganizationSubscription;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebOrganizationSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $organization = $request->attributes->get('activeOrganization');

        $subscription = OrganizationSubscription::where('organization_id', $organization->id)
            ->whereIn('status', ['ACTIVE', 'CANCELLED', 'SUSPENDED', 'EXPIRED'])
            ->latest('id')
            ->first();

        // Reuse this lookup in feature middleware and feature-gated controllers.
        $request->attributes->set('activeOrganizationSubscription', $subscription);

        if ($subscription?->status === 'SUSPENDED') {
            return redirect()->route('web.billing.index')
                ->with('error', 'Organization subscription is suspended. Please contact support.');
        }

        if ($subscription?->hasAccess()) {
            return $next($request);
        }

        return redirect()->route('web.billing.index')
            ->with('warning', 'An active organization subscription is required. Please renew your plan.');
    }
}
