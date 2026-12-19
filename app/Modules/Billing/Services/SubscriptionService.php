<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Order;
use App\Models\Organization;
use App\Modules\Billing\Models\OrganizationSubscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    /**
     * Called only after a trusted payment integration has marked the order PAID.
     */
    public function activateFromPaidOrder(Order $order): OrganizationSubscription
    {
        return DB::transaction(function () use ($order): OrganizationSubscription {
            $order = Order::whereKey($order->id)->lockForUpdate()->with('items')->firstOrFail();

            if ($order->subscription_activated_at) {
                return OrganizationSubscription::where('organization_id', $order->organization_id)
                    ->whereIn('status', ['ACTIVE', 'CANCELLED', 'EXPIRED', 'SUSPENDED'])
                    ->latest('id')->firstOrFail();
            }

            if ($order->status !== 'PAID' || $order->type !== 'ORGANIZATION_SUBSCRIPTION') {
                throw ValidationException::withMessages([
                    'order' => 'Only a paid organization subscription order can be activated.',
                ]);
            }

            // Serialize activations for an organization, including when no subscription exists yet.
            Organization::whereKey($order->organization_id)->lockForUpdate()->firstOrFail();

            $item = $order->items->firstWhere('item_type', 'SUBSCRIPTION_PLAN');
            if (!$item) {
                throw ValidationException::withMessages(['order' => 'Subscription plan item was not found.']);
            }

            $plan = SubscriptionPlan::findOrFail($item->item_id);
            // Preserve the term accepted at checkout even if Superadmin edits the plan later.
            $billingIntervalDays = (int) data_get($item->metadata, 'billing_interval_days', $plan->billing_interval_days);

            if ($plan->is_permanent || $billingIntervalDays < 1) {
                throw ValidationException::withMessages(['plan' => 'Subscription billing interval must be greater than zero.']);
            }

            $current = OrganizationSubscription::where('organization_id', $order->organization_id)
                ->whereIn('status', ['ACTIVE', 'CANCELLED', 'SUSPENDED'])
                ->latest('id')->lockForUpdate()->first();

            if ($current?->status === 'SUSPENDED') {
                throw ValidationException::withMessages(['subscription' => 'A suspended organization subscription cannot be renewed automatically.']);
            }

            $now = now();

            // Upgrade a permanent Free subscription in place instead of leaving duplicate active rows.
            if ($current && $current->plan?->is_permanent && $current->status === 'ACTIVE') {
                $current->update([
                    'subscription_plan_id' => $plan->id,
                    'order_id' => $order->id,
                    'status' => 'ACTIVE',
                    'starts_at' => $now,
                    'ends_at' => $now->copy()->addDays($billingIntervalDays),
                    'cancelled_at' => null,
                    'scheduled_plan_id' => null,
                    'change_effective_at' => null,
                    'scheduled_billing_interval_days' => null,
                ]);
                $order->update(['subscription_activated_at' => now()]);
                return $current->fresh(['plan', 'scheduledPlan']);
            }

            $currentEndsAt = $current?->effectiveEndsAt();

            if ($current && $currentEndsAt && $currentEndsAt->gt($now)
                && in_array($current->status, ['ACTIVE', 'CANCELLED'], true)) {
                // Promote a paid scheduled plan when its period has started.
                if ($current->status === 'ACTIVE'
                    && $current->scheduled_plan_id !== null
                    && $current->change_effective_at !== null
                    && $current->change_effective_at->lte($now)) {
                    $scheduledPlan = $current->scheduledPlan;

                    if ($scheduledPlan) {
                        $current->subscription_plan_id = $scheduledPlan->id;
                        $current->starts_at = $current->change_effective_at;
                        $current->ends_at = $currentEndsAt;
                        $current->scheduled_plan_id = null;
                        $current->change_effective_at = null;
                        $current->scheduled_billing_interval_days = null;
                    }
                }

                $current->status = 'ACTIVE';
                $current->cancelled_at = null;
                $current->order_id = $order->id;

                if ((int) $current->subscription_plan_id === (int) $plan->id) {
                    $current->ends_at = $current->ends_at->copy()->addDays($billingIntervalDays);
                    $current->scheduled_plan_id = null;
                    $current->change_effective_at = null;
                    $current->scheduled_billing_interval_days = null;
                } else {
                    $current->scheduled_plan_id = $plan->id;
                    $current->change_effective_at = $current->ends_at;
                    $current->scheduled_billing_interval_days = $billingIntervalDays;
                }

                $current->save();
                $order->update(['subscription_activated_at' => now()]);
                return $current->fresh(['plan', 'scheduledPlan']);
            }

            $subscription = OrganizationSubscription::create([
                'organization_id' => $order->organization_id,
                'subscription_plan_id' => $plan->id,
                'order_id' => $order->id,
                'status' => 'ACTIVE',
                'starts_at' => $now,
                'ends_at' => $now->copy()->addDays($billingIntervalDays),
            ]);

            $order->update(['subscription_activated_at' => now()]);

            return $subscription->load(['plan', 'scheduledPlan']);
        });
    }

    public function cancelAtPeriodEnd(OrganizationSubscription $subscription): OrganizationSubscription
    {
        return DB::transaction(function () use ($subscription): OrganizationSubscription {
            // Use the same organization-first lock order as payment activation.
            Organization::whereKey($subscription->organization_id)->lockForUpdate()->firstOrFail();

            $subscription = OrganizationSubscription::whereKey($subscription->id)
                ->lockForUpdate()
                ->with(['plan', 'scheduledPlan'])
                ->firstOrFail();

            if ($subscription->plan?->is_permanent) {
                throw ValidationException::withMessages(['subscription' => 'The permanent Free plan cannot be cancelled.']);
            }

            if (!$subscription->hasAccess() || $subscription->status !== 'ACTIVE') {
                throw ValidationException::withMessages(['subscription' => 'Only an active subscription can be cancelled.']);
            }

            $subscription->update([
                'status' => 'CANCELLED',
                'cancelled_at' => now(),
                'scheduled_plan_id' => null,
                'change_effective_at' => null,
                'scheduled_billing_interval_days' => null,
            ]);

            return $subscription->fresh(['plan', 'scheduledPlan']);
        });
    }

    public function suspend(OrganizationSubscription $subscription): OrganizationSubscription
    {
        return DB::transaction(function () use ($subscription): OrganizationSubscription {
            // Keep the organization-first lock order consistent with activation and cancellation.
            Organization::whereKey($subscription->organization_id)->lockForUpdate()->firstOrFail();

            $subscription = OrganizationSubscription::whereKey($subscription->id)
                ->lockForUpdate()
                ->with(['plan', 'scheduledPlan'])
                ->firstOrFail();

            $subscription->update([
                'status' => 'SUSPENDED',
                'scheduled_plan_id' => null,
                'change_effective_at' => null,
                'scheduled_billing_interval_days' => null,
            ]);

            return $subscription->fresh(['plan', 'scheduledPlan']);
        });
    }
}
