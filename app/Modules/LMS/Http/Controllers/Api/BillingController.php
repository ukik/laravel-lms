<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Order;
use App\Models\Organization;
use App\Modules\Billing\Models\OrganizationSubscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\SubscriptionService;
use App\Modules\Billing\Services\OrganizationSubscriptionResolver;
use App\Modules\Billing\Services\SubscriptionEntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BillingController extends Controller
{
    public function plans(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => SubscriptionPlan::where('is_active', true)->where('slug', '!=', 'free')->orderBy('price')->get()]);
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
        $orders = Order::where('organization_id', $organization->id)->where('user_id', $request->user()->id)
            ->with(['items', 'invoice', 'payments'])->latest('id')->paginate(20);
        return response()->json(['success' => true, 'data' => $orders]);
    }

    public function checkout(Request $request, OrganizationSubscriptionResolver $subscriptions): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $data = $request->validate([
            'type' => ['required', 'in:ORGANIZATION_SUBSCRIPTION,COURSE_PURCHASE'],
            'plan_id' => ['required_if:type,ORGANIZATION_SUBSCRIPTION', 'nullable', 'integer'],
            'course_id' => ['required_if:type,COURSE_PURCHASE', 'nullable', 'integer'],
        ]);

        if ($data['type'] === 'ORGANIZATION_SUBSCRIPTION') {
            abort_unless(
                $request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']),
                403,
                'Only organization owners and administrators can purchase a subscription.'
            );

            $order = app(\App\Modules\Billing\Services\OrderCheckoutService::class)
                ->createSubscriptionOrder($organization, $request->user(), (int) $data['plan_id']);

            return response()->json([
                'success' => true,
                'message' => 'Order created. Select a payment method to continue. Access is granted only after verified payment.',
                'data' => $order,
            ], 201);
        }

        if ($data['type'] === 'ORGANIZATION_SUBSCRIPTION') {
            abort_unless(
                $request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']),
                403,
                'Only organization owners and administrators can purchase a subscription.'
            );
            $item = SubscriptionPlan::where('is_active', true)->where('slug', '!=', 'free')->findOrFail($data['plan_id']);
            abort_if((float) $item->price <= 0 || $item->billing_interval_days < 1, 422, 'Paid plans must have a valid price and billing interval.');
            $itemType = 'SUBSCRIPTION_PLAN';
            $name = $item->name;
            $itemId = $item->id;
            $price = $item->price;
            $currency = $item->currency;
            $metadata = ['billing_interval_days' => $item->billing_interval_days];
        } else {
            abort_unless(
                $request->user()->hasOrganizationRole($organization->id, ['STUDENT']),
                403,
                'Only active students can purchase a course.'
            );
            $item = Course::where('organization_id', $organization->id)->where('status', 'PUBLISHED')
                ->where('visibility', 'PUBLIC')->findOrFail($data['course_id']);
            abort_if((float) $item->price <= 0, 422, 'Free courses should use the enrollment endpoint.');
            $alreadyEnrolled = $item->enrollments()->where('user_id', $request->user()->id)
                ->whereIn('status', ['ACTIVE', 'COMPLETED'])->exists();
            abort_if($alreadyEnrolled, 409, 'You already have access to this course.');
            $itemType = 'COURSE';
            $name = $item->title;
            $itemId = $item->id;
            $price = (float) $item->price;
            $currency = $item->currency;
            $metadata = ['course_id' => $item->id];
        }

        $order = DB::transaction(function () use ($organization, $request, $data, $itemType, $name, $itemId, $price, $currency, $metadata) {
            // Serialize checkouts within the organization to prevent duplicate pending orders.
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();

            if ($data['type'] === 'COURSE_PURCHASE') {
                $subscription = $subscriptions->current($organization);

                abort_unless(
                    $subscription?->hasAccess(),
                    402,
                    'An active organization subscription is required to purchase paid courses.'
                );

                $course = Course::where('organization_id', $organization->id)
                    ->lockForUpdate()
                    ->findOrFail($itemId);

                abort_if((float) $course->price <= 0, 422, 'Free courses should use the enrollment endpoint.');

                $alreadyEnrolled = $course->enrollments()
                    ->where('user_id', $request->user()->id)
                    ->whereIn('status', ['ACTIVE', 'COMPLETED'])
                    ->exists();

                abort_if($alreadyEnrolled, 409, 'You already have access to this course.');

                $name = $course->title;
                $price = $course->price;
                $currency = $course->currency;
                $metadata = ['course_id' => $course->id];
            } else {
                $plan = SubscriptionPlan::where('is_active', true)
                    ->lockForUpdate()
                    ->findOrFail($itemId);

                $name = $plan->name;
                $price = $plan->price;
                $currency = $plan->currency;
                $metadata = ['billing_interval_days' => $plan->billing_interval_days];
            }

            abort_unless(
                $currency === 'IDR' && (float) $price >= 1 && (float) $price === (float) (int) $price,
                422,
                'Current payment methods support whole-number IDR amounts only.'
            );

            $pendingQuery = Order::where('organization_id', $organization->id)
                ->where('type', $data['type'])
                ->where('status', 'PENDING')
                ->where('expires_at', '>', now());

            if ($data['type'] === 'ORGANIZATION_SUBSCRIPTION') {
                // A subscription checkout is organization-wide, not user-specific.
                $pendingQuery->whereHas('items', fn ($query) => $query->where('item_type', 'SUBSCRIPTION_PLAN'));
            } else {
                $pendingQuery->where('user_id', $request->user()->id)
                    ->whereHas('items', fn ($query) => $query
                        ->where('item_type', $itemType)
                        ->where('item_id', $itemId));
            }

            abort_if($pendingQuery->exists(), 409, 'A pending order already exists for this item.');

            $order = Order::create([
                'order_number' => 'LMS-' . now()->format('Ymd') . '-' . Str::upper(Str::random(10)),
                'organization_id' => $organization->id, 'user_id' => $request->user()->id,
                'type' => $data['type'], 'status' => 'PENDING', 'currency' => $currency,
                'subtotal' => $price, 'discount_total' => 0, 'total' => $price, 'expires_at' => now()->addHours(24),
            ]);
            $order->items()->create([
                'item_type' => $itemType, 'item_id' => $itemId, 'name' => $name, 'quantity' => 1,
                'unit_price' => $price, 'total' => $price, 'metadata' => $metadata,
            ]);
            $order->invoice()->create([
                'invoice_number' => 'INV-' . now()->format('Ymd') . '-' . Str::upper(Str::random(10)),
                'status' => 'UNPAID', 'currency' => $currency, 'subtotal' => $price,
                'discount_total' => 0, 'total' => $price, 'issued_at' => now(), 'due_at' => now()->addHours(24),
            ]);
            $order->payments()->create(['status' => 'PENDING', 'currency' => $currency, 'amount' => $price, 'expires_at' => now()->addHours(24)]);
            return $order->load(['items', 'invoice', 'payments']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Order created. Select a payment method to continue. Access is granted only after verified payment.',
            'data' => $order,
        ], 201);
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
            ->where('status', 'ACTIVE')->latest('id')->firstOrFail();

        $subscriptions->cancelAtPeriodEnd($subscription);

        return response()->json([
            'success' => true,
            'message' => 'Subscription cancellation is scheduled at the end of the current period.',
            'data' => $subscription->fresh(['plan', 'scheduledPlan']),
        ]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $invoices = Invoice::whereHas('order', fn ($query) => $query
            ->where('organization_id', $organization->id)->where('user_id', $request->user()->id))
            ->with('order.items')->latest('id')->paginate(20);
        return response()->json(['success' => true, 'data' => $invoices]);
    }
}