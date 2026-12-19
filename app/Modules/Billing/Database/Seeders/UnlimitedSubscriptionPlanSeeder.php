<?php

namespace App\Modules\Billing\Database\Seeders;

use App\Modules\Billing\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class UnlimitedSubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plan = SubscriptionPlan::firstOrNew(['slug' => 'unlimited']);

        if (! $plan->exists) {
            $plan->fill([
                'name' => 'Unlimited',
                'description' => 'Paket berbayar tanpa batas kuota resource. Tetap mengikuti batas teknis platform.',
                'price' => 0,
                'currency' => 'IDR',
                'billing_interval_days' => 30,
                // Keep inactive until Superadmin configures the actual price.
                'is_active' => false,
                'is_permanent' => false,
            ]);
        }

        // Null means unlimited in SubscriptionEntitlementService.
        // Keep this list aligned with the quota keys enforced by LMS.
        $plan->fill([
            'features' => [
                'assessments' => true,
                'attendance' => true,
                'announcements' => true,
                'video_streaming' => true,
                'certificates' => true,
                'reports' => true,
            ],
            'limits' => [
                'max_members' => null,
                'max_courses' => null,
                'max_storage_mb' => null,
                'max_attachment_size_mb' => null,
                'max_attachments' => null,
                'max_video_size_mb' => null,
                'max_video_assets' => null,
                'max_media_files' => null,
            ],
            'max_members' => null,
            'max_courses' => null,
            'is_permanent' => false,
        ]);

        $plan->save();
    }
}
