<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Organization;
use App\Modules\LMS\Models\SubscriptionPlan;
use App\Modules\LMS\Models\OrganizationSubscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessSubscriptions extends Command
{
    protected $signature = 'subscriptions:process';
    protected $description = 'Apply scheduled subscription changes and expire overdue subscriptions and orders';

    public function handle(): int
    {
        OrganizationSubscription::where('status', 'ACTIVE')
            ->whereNotNull('scheduled_plan_id')
            ->where('change_effective_at', '<=', now())
            ->orderBy('id')->chunkById(100, function ($items): void {
                foreach ($items as $item) {
                    DB::transaction(function () use ($item): void {
                        $subscription = OrganizationSubscription::whereKey($item->id)->lockForUpdate()->first();
                        if (!$subscription || $subscription->status !== 'ACTIVE'
                            || !$subscription->scheduled_plan_id
                            || !$subscription->change_effective_at
                            || $subscription->change_effective_at->gt(now())) {
                            return;
                        }

                        $plan = $subscription->scheduledPlan;
                        if (!$plan || (!$plan->is_permanent && $plan->billing_interval_days < 1)) {
                            return;
                        }

                        $effectiveAt = $subscription->change_effective_at->copy();
                        $subscription->update([
                            'subscription_plan_id' => $plan->id,
                            'starts_at' => $effectiveAt,
                            'ends_at' => $plan->is_permanent ? null : $effectiveAt->copy()->addDays($plan->billing_interval_days),
                            'scheduled_plan_id' => null,
                            'change_effective_at' => null,
                        ]);
                    });
                }
            });

        $expiredOrganizationIds = OrganizationSubscription::whereIn('status', ['ACTIVE', 'CANCELLED'])
            ->whereNotNull('ends_at')->where('ends_at', '<=', now())
            ->whereHas('plan', fn ($query) => $query->where('is_permanent', false))
            ->pluck('organization_id')->unique();

        $expiredCount = OrganizationSubscription::whereIn('status', ['ACTIVE', 'CANCELLED'])
            ->whereNotNull('ends_at')->where('ends_at', '<=', now())
            ->whereHas('plan', fn ($query) => $query->where('is_permanent', false))
            ->update(['status' => 'EXPIRED']);

        // Premium expiry falls back to the permanent Free plan without deleting organization data.
        if ($expiredOrganizationIds->isNotEmpty()) {
            $freePlan = SubscriptionPlan::where('slug', 'free')->where('is_permanent', true)->first();
            if ($freePlan) {
                foreach ($expiredOrganizationIds as $organizationId) {
                    DB::transaction(function () use ($organizationId, $freePlan): void {
                        Organization::whereKey($organizationId)->lockForUpdate()->first();
                        $hasCurrentAccess = OrganizationSubscription::where('organization_id', $organizationId)
                            ->whereIn('status', ['ACTIVE', 'CANCELLED'])
                            ->where(function ($query): void {
                                $query->whereNull('ends_at')->orWhere('ends_at', '>', now());
                            })->exists();
                        $hasSuspendedSubscription = OrganizationSubscription::where('organization_id', $organizationId)
                            ->where('status', 'SUSPENDED')->exists();

                        if (! $hasCurrentAccess && ! $hasSuspendedSubscription) {
                            OrganizationSubscription::create([
                                'organization_id' => $organizationId,
                                'subscription_plan_id' => $freePlan->id,
                                'status' => 'ACTIVE',
                                'starts_at' => now(),
                                'ends_at' => null,
                            ]);
                        }
                    });
                }
            }
        }

        $expiredOrders = Order::where('status', 'PENDING')
            ->whereNotNull('expires_at')->where('expires_at', '<=', now());

        $orderIds = (clone $expiredOrders)->pluck('id');
        if ($orderIds->isNotEmpty()) {
            DB::transaction(function () use ($expiredOrders, $orderIds): void {
                $expiredOrders->update(['status' => 'EXPIRED']);
                DB::table('payments')->whereIn('order_id', $orderIds)->where('status', 'PENDING')->update(['status' => 'EXPIRED']);
                DB::table('invoices')->whereIn('order_id', $orderIds)->where('status', 'UNPAID')->update(['status' => 'EXPIRED']);
            });
        }

        $this->info("Expired subscriptions: {$expiredCount}; expired orders: {$orderIds->count()}.");
        return self::SUCCESS;
    }
}
