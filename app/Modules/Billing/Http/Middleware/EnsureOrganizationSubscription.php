<?php

namespace App\Modules\Billing\Http\Middleware;

use App\Modules\Billing\Services\OrganizationSubscriptionResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = trim($request->path(), '/');
        $billingPaths = [
            'api/organization/subscription-plans',
            'api/organization/subscription',
            'api/organization/orders',
            'api/organization/invoices',
            'api/organization/checkout',
            'api/organization/subscription/cancel',
        ];

        if (in_array($path, $billingPaths, true)
            || str_starts_with($path, 'api/organization/payments')
            || $path === 'api/organization/billing/bank-accounts'
            || preg_match('#^api/organization/orders/[0-9]+/payment$#', $path)) {
            return $next($request);
        }

        $organization = $request->attributes->get('activeOrganization');
        $subscription = app(OrganizationSubscriptionResolver::class)->current($organization);

        if ($subscription?->status === 'SUSPENDED') {
            return response()->json([
                'success' => false,
                'message' => 'Organization subscription is suspended. Please contact support.',
                'data' => ['subscription_status' => $subscription->effective_status],
            ], 403);
        }

        if ($subscription?->hasAccess()) {
            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => 'An active organization subscription is required to perform this action.',
            'data' => ['subscription_status' => $subscription?->effective_status ?? 'NONE'],
        ], 402);
    }
}
