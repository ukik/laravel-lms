<?php

namespace App\Modules\Billing\Listeners;

use App\Models\Organization;
use App\Modules\Billing\Services\OrganizationSubscriptionProvisioner;
use App\Modules\Core\Events\OrganizationProvisioned;

class ProvisionOrganizationSubscription
{
    public function handle(OrganizationProvisioned $event): void
    {
        $organization = Organization::findOrFail($event->organizationId);

        app(OrganizationSubscriptionProvisioner::class)->provisionFree($organization);
    }
}
