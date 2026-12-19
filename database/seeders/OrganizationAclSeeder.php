<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Modules\ACL\Services\OrganizationSystemRoleProvisioner;
use Illuminate\Database\Seeder;

class OrganizationAclSeeder extends Seeder
{
    public function run(): void
    {
        $provisioner = app(OrganizationSystemRoleProvisioner::class);

        Organization::query()
            ->withTrashed()
            ->chunkById(100, function ($organizations) use ($provisioner): void {
                foreach ($organizations as $organization) {
                    $provisioner->provision($organization);
                }
            });
    }
}
