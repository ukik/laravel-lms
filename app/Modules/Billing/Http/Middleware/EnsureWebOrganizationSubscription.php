<?php

namespace App\Modules\Billing\Http\Middleware;

use App\Modules\Billing\Services\OrganizationSubscriptionResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebOrganizationSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $organization = $request->attributes->get('activeOrganization');
        $subscription = app(OrganizationSubscriptionResolver::class)->current($organization);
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
