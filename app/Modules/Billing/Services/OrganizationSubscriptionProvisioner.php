<?php

namespace App\Modules\Billing\Services;

use App\Models\Organization;
use App\Modules\Billing\Models\OrganizationSubscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;

class OrganizationSubscriptionProvisioner
{
    public function provisionFree(Organization $organization): OrganizationSubscription
    {
        return DB::transaction(function () use ($organization): OrganizationSubscription {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();

            $plan = SubscriptionPlan::firstOrCreate(
                ['slug' => 'free'],
                [
                    'name' => 'Free',
                    'description' => 'Paket dasar LMS permanen tanpa masa kedaluwarsa.',
                    'price' => 0,
                    'currency' => 'IDR',
                    'billing_interval_days' => 0,
                    'features' => [
                        'assessments' => true,
                        'attendance' => true,
                        'announcements' => true,
                        'video_streaming' => true,
                        'certificates' => false,
                        'reports' => false,
                    ],
                    'limits' => ['max_members' => 50, 'max_courses' => 5],
                    'max_members' => 50,
                    'max_courses' => 5,
                    'is_active' => true,
                    'is_permanent' => true,
                ]
            );

            // Preserve configurable Free entitlements while enforcing its permanent, zero-cost invariant.
            $plan->update([
                'price' => 0,
                'billing_interval_days' => 0,
                'is_permanent' => true,
                'is_active' => true,
            ]);

            $existing = OrganizationSubscription::where('organization_id', $organization->id)
                ->latest('id')
                ->first();

            if ($existing) {
                return $existing->load(['plan', 'scheduledPlan']);
            }

            return OrganizationSubscription::create([
                'organization_id' => $organization->id,
                'subscription_plan_id' => $plan->id,
                'status' => 'ACTIVE',
                'starts_at' => now(),
                'ends_at' => null,
            ])->load(['plan', 'scheduledPlan']);
        });
    }
}
