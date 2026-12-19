<?php

namespace App\Modules\Billing\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Order;
use App\Modules\Billing\Models\OrganizationSubscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\OrganizationSubscriptionResolver;
use App\Modules\Billing\Services\SubscriptionEntitlementService;
use App\Modules\Billing\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationBillingController extends Controller
{
    public function plans(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => SubscriptionPlan::where('is_active', true)
                ->where('slug', '!=', 'free')
                ->orderBy('price')
                ->get(),
        ]);
    }

    public function subscription(Request $request, SubscriptionEntitlementService $entitlements): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $subscription = app(OrganizationSubscriptionResolver::class)->current($organization);

        return response()->json([
            'success' => true,
            'data' => $subscription,
            'access_active' => $subscription?->hasAccess() ?? false,
            'entitlements' => $subscription ? [
                'features' => $entitlements->features($subscription),
                'limits' => $entitlements->limits($subscription),
            ] : ['features' => [], 'limits' => []],
        ]);
    }

    public function orders(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $orders = Order::where('organization_id', $organization->id)
            ->where('type', 'ORGANIZATION_SUBSCRIPTION')
            ->where('user_id', $request->user()->id)
            ->with(['items', 'invoice', 'payments'])
            ->latest('id')
            ->paginate(20);

        return response()->json(['success' => true, 'data' => $orders]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $invoices = Invoice::whereHas('order', fn ($query) => $query
            ->where('organization_id', $organization->id)
            ->where('type', 'ORGANIZATION_SUBSCRIPTION')
            ->where('user_id', $request->user()->id))
            ->with('order.items')
            ->latest('id')
            ->paginate(20);

        return response()->json(['success' => true, 'data' => $invoices]);
    }

    public function cancelSubscription(Request $request, SubscriptionService $subscriptions): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');

        abort_unless(
            $request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']),
            403,
            'Only organization owners and administrators can cancel a subscription.'
        );

        $subscription = OrganizationSubscription::where('organization_id', $organization->id)
            ->where('status', 'ACTIVE')
            ->latest('id')
            ->firstOrFail();

        $subscriptions->cancelAtPeriodEnd($subscription);

        return response()->json([
            'success' => true,
            'message' => 'Subscription cancellation is scheduled at the end of the current period.',
            'data' => $subscription->fresh(['plan', 'scheduledPlan']),
        ]);
    }
}
