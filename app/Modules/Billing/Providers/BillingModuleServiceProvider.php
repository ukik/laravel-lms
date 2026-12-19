<?php

namespace App\Modules\Billing\Providers;

use App\Modules\Billing\Listeners\ProvisionOrganizationSubscription;
use App\Modules\Core\Events\OrganizationProvisioned;
use Illuminate\Support\ServiceProvider;

class BillingModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app['events']->listen(
            OrganizationProvisioned::class,
            ProvisionOrganizationSubscription::class
        );
    }
}
