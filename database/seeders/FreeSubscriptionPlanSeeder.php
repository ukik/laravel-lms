<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Modules\LMS\Models\OrganizationSubscription;
use App\Modules\LMS\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class FreeSubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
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

        $plan->update([
            'price' => 0,
            'billing_interval_days' => 0,
            'is_permanent' => true,
            'is_active' => true,
        ]);

        // Backfill organizations that predate subscription provisioning, without replacing existing plans.
        Organization::query()
            ->whereDoesntHave('subscriptions', function ($query): void {
                $query->where('status', 'SUSPENDED')
                    ->orWhere(function ($query): void {
                        $query->whereIn('status', ['ACTIVE', 'CANCELLED'])
                            ->where(function ($query): void {
                                $query->whereNull('ends_at')->orWhere('ends_at', '>', now());
                            });
                    });
            })
            ->chunkById(100, function ($organizations) use ($plan): void {
            foreach ($organizations as $organization) {
                OrganizationSubscription::firstOrCreate(
                    ['organization_id' => $organization->id],
                    [
                        'subscription_plan_id' => $plan->id,
                        'status' => 'ACTIVE',
                        'starts_at' => now(),
                        'ends_at' => null,
                    ]
                );
            }
        });
    }
}
