<?php

use App\Providers\AppServiceProvider;
use App\Modules\LMS\Providers\LMSModuleServiceProvider;
use App\Modules\Billing\Providers\BillingModuleServiceProvider;

return [
    AppServiceProvider::class,
    LMSModuleServiceProvider::class,
    BillingModuleServiceProvider::class,
];
