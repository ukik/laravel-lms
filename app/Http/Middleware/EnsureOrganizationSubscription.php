<?php

namespace App\Http\Middleware;

use App\Models\OrganizationSubscription;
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

        if (in_array($path, $billingPaths, true)) {
            return $next($request);
        }

        $organization = $request->attributes->get('activeOrganization');
        $subscription = OrganizationSubscription::where('organization_id', $organization->id)
            ->whereIn('status', ['ACTIVE', 'CANCELLED', 'SUSPENDED', 'EXPIRED'])
            ->latest('id')->first();

        if ($subscription?->status === 'SUSPENDED') {
            return response()->json([
                'success' => false,
                'message' => 'Organization subscription is suspended. Please contact support.',
            ], 403);
        }

        if ($subscription?->hasAccess()) {
            return $next($request);
        }

        $learnerPaths = [
            'api/organization/course-catalog',
            'api/organization/my-courses',
            'api/organization/available-assessments',
            'api/organization/available-assignments',
            'api/organization/my-attendance',
            'api/organization/my-announcements',
            'api/organization/my-certificates',
            'api/organization/my-children',
            'api/organization/attachments',
        ];

        $isLearnerPath = in_array($path, $learnerPaths, true)
            || preg_match('#^api/organization/(assessments|assignments|my-courses/\d+|my-children/\d+/(attendance|learning)|attachments/\d+|courses/\d+/lessons/\d+/video)#', $path) === 1;

        if ($request->isMethod('GET') && !$isLearnerPath) {
            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => 'An active organization subscription is required to perform this action.',
            'data' => ['subscription_status' => $subscription?->status ?? 'NONE'],
        ], 402);
    }
}
