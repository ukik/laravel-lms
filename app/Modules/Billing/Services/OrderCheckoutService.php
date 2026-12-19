<?php

namespace App\Modules\Billing\Services;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Billing\Models\Order;
use App\Modules\Billing\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderCheckoutService
{
    /**
     * Create an organization-wide paid subscription order.
     * LMS course purchase rules deliberately do not live in this service.
     */
    public function createSubscriptionOrder(Organization $organization, User $user, int $planId): Order
    {
        return DB::transaction(function () use ($organization, $user, $planId): Order {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();

            $plan = SubscriptionPlan::where('is_active', true)
                ->where('slug', '!=', 'free')
                ->lockForUpdate()
                ->findOrFail($planId);

            if ((float) $plan->price < 1 || (int) $plan->billing_interval_days < 1) {
                throw ValidationException::withMessages([
                    'plan_id' => 'Paid plans must have a valid price and billing interval.',
                ]);
            }

            if ($plan->currency !== 'IDR'
                || (float) $plan->price !== (float) (int) $plan->price) {
                throw ValidationException::withMessages([
                    'plan_id' => 'Current payment methods support whole-number IDR amounts only.',
                ]);
            }

            $pendingExists = Order::where('organization_id', $organization->id)
                ->where('type', 'ORGANIZATION_SUBSCRIPTION')
                ->where('status', 'PENDING')
                ->where('expires_at', '>', now())
                ->whereHas('items', fn ($query) => $query
                    ->where('item_type', 'SUBSCRIPTION_PLAN'))
                ->exists();

            if ($pendingExists) {
                throw ValidationException::withMessages([
                    'plan_id' => 'A pending subscription order already exists for this organization.',
                ]);
            }

            $order = Order::create([
                'order_number' => 'LMS-' . now()->format('Ymd') . '-' . Str::upper(Str::random(10)),
                'organization_id' => $organization->id,
                'user_id' => $user->id,
                'type' => 'ORGANIZATION_SUBSCRIPTION',
                'status' => 'PENDING',
                'currency' => $plan->currency,
                'subtotal' => $plan->price,
                'discount_total' => 0,
                'total' => $plan->price,
                'expires_at' => now()->addHours(24),
            ]);

            $order->items()->create([
                'item_type' => 'SUBSCRIPTION_PLAN',
                'item_id' => $plan->id,
                'name' => $plan->name,
                'quantity' => 1,
                'unit_price' => $plan->price,
                'total' => $plan->price,
                'metadata' => ['billing_interval_days' => $plan->billing_interval_days],
            ]);

            $order->invoice()->create([
                'invoice_number' => 'INV-' . now()->format('Ymd') . '-' . Str::upper(Str::random(10)),
                'status' => 'UNPAID',
                'currency' => $plan->currency,
                'subtotal' => $plan->price,
                'discount_total' => 0,
                'total' => $plan->price,
                'issued_at' => now(),
                'due_at' => now()->addHours(24),
            ]);

            $order->payments()->create([
                'status' => 'PENDING',
                'currency' => $plan->currency,
                'amount' => $plan->price,
                'expires_at' => now()->addHours(24),
            ]);

            return $order->load(['items', 'invoice', 'payments']);
        });
    }
}
