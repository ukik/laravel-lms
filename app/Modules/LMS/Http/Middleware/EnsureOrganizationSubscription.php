<?php

namespace App\Modules\LMS\Http\Middleware;

use App\Modules\LMS\Models\OrganizationSubscription;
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

        // Billing must remain available so OWNER/ADMIN can renew an expired plan.
        if (in_array($path, $billingPaths, true)
            || str_starts_with($path, 'api/organization/payments')
            || $path === 'api/organization/billing/bank-accounts'
            || preg_match('#^api/organization/orders/[0-9]+/payment$#', $path)) {
            return $next($request);
        }

        $organization = $request->attributes->get('activeOrganization');
        $subscription = OrganizationSubscription::where('organization_id', $organization->id)
            ->whereIn('status', ['ACTIVE', 'CANCELLED', 'SUSPENDED', 'EXPIRED'])
            ->latest('id')
            ->first();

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

        // Without an active subscription, all organization operations are blocked.
        // Authentication and billing routes remain available outside this middleware.
        return response()->json([
            'success' => false,
            'message' => 'An active organization subscription is required to perform this action.',
            'data' => ['subscription_status' => $subscription?->effective_status ?? 'NONE'],
        ], 402);
    }
}
