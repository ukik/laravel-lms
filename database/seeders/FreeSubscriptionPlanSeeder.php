<?php

namespace Database\\Seeders;

use App\\Modules\\LMS\\Models\\SubscriptionPlan;
use Illuminate\\Database\\Seeder;

class FreeSubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        SubscriptionPlan::firstOrCreate(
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
    }
}
