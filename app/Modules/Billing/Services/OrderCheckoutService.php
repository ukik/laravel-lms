<?php

namespace App\Modules\Billing\Services;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Billing\Models\Order;
use App\Modules\Billing\Models\SubscriptionPlan;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderCheckoutService
{
    /**
     * Billing owns order, invoice and payment creation.
     * The calling domain resolves and authorizes the purchasable item inside
     * the same transaction without making Billing depend on that domain.
     */
    public function createOrder(
        Organization $organization,
        User $user,
        string $type,
        Closure $resolveItem
    ): Order {
        if ($type !== 'ORGANIZATION_SUBSCRIPTION') {
            throw ValidationException::withMessages([
                'checkout' => 'Billing checkout is reserved for organization subscriptions.',
            ]);
        }

        return DB::transaction(function () use ($organization, $user, $type, $resolveItem): Order {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();

            $item = $resolveItem();
            $price = $item['price'];
            $currency = $item['currency'];

            if ($currency !== 'IDR'
                || (float) $price < 1
                || (float) $price !== (float) (int) $price) {
                throw ValidationException::withMessages([
                    'checkout' => 'Current payment methods support positive whole-number IDR amounts only.',
                ]);
            }

            $pendingQuery = Order::where('organization_id', $organization->id)
                ->where('type', $type)
                ->where('status', 'PENDING')
                ->where('expires_at', '>', now());

            if ($type === 'ORGANIZATION_SUBSCRIPTION') {
                $pendingQuery->whereHas('items', fn ($query) => $query
                    ->where('item_type', 'SUBSCRIPTION_PLAN'));
            } else {
                $pendingQuery->where('user_id', $user->id)
                    ->whereHas('items', fn ($query) => $query
                        ->where('item_type', $item['item_type'])
                        ->where('item_id', $item['item_id']));
            }

            if ($pendingQuery->exists()) {
                throw ValidationException::withMessages([
                    'checkout' => 'A pending order already exists for this item.',
                ]);
            }

            $order = Order::create([
                'order_number' => 'LMS-' . now()->format('Ymd') . '-' . Str::upper(Str::random(10)),
                'organization_id' => $organization->id,
                'user_id' => $user->id,
                'type' => $type,
                'status' => 'PENDING',
                'currency' => $currency,
                'subtotal' => $price,
                'discount_total' => 0,
                'total' => $price,
                'expires_at' => now()->addHours(24),
            ]);

            $order->items()->create([
                'item_type' => $item['item_type'],
                'item_id' => $item['item_id'],
                'name' => $item['name'],
                'quantity' => 1,
                'unit_price' => $price,
                'total' => $price,
                'metadata' => $item['metadata'] ?? [],
            ]);

            $order->invoice()->create([
                'invoice_number' => 'INV-' . now()->format('Ymd') . '-' . Str::upper(Str::random(10)),
                'status' => 'UNPAID',
                'currency' => $currency,
                'subtotal' => $price,
                'discount_total' => 0,
                'total' => $price,
                'issued_at' => now(),
                'due_at' => now()->addHours(24),
            ]);

            $order->payments()->create([
                'status' => 'PENDING',
                'currency' => $currency,
                'amount' => $price,
                'expires_at' => now()->addHours(24),
            ]);

            return $order->load(['items', 'invoice', 'payments']);
        });
    }

    public function createSubscriptionOrder(Organization $organization, User $user, int $planId): Order
    {
        return $this->createOrder(
            $organization,
            $user,
            'ORGANIZATION_SUBSCRIPTION',
            function () use ($planId): array {
                $plan = SubscriptionPlan::where('is_active', true)
                    ->where('slug', '!=', 'free')
                    ->lockForUpdate()
                    ->findOrFail($planId);

                if ((float) $plan->price < 1 || (int) $plan->billing_interval_days < 1) {
                    throw ValidationException::withMessages([
                        'plan_id' => 'Paid plans must have a valid price and billing interval.',
                    ]);
                }

                return [
                    'item_type' => 'SUBSCRIPTION_PLAN',
                    'item_id' => $plan->id,
                    'name' => $plan->name,
                    'price' => $plan->price,
                    'currency' => $plan->currency,
                    'metadata' => ['billing_interval_days' => $plan->billing_interval_days],
                ];
            }
        );
    }
}
