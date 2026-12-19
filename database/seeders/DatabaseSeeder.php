<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PermissionSeeder::class);
        $this->call(FreeSubscriptionPlanSeeder::class);
        $this->call(UnlimitedSubscriptionPlanSeeder::class);

        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoDataSeeder::class);
        }

        $this->call(OrganizationAclSeeder::class);
    }
}
