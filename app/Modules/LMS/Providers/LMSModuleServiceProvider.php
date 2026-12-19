<?php

namespace App\Modules\LMS\Providers;

use App\Modules\Billing\Events\PaymentOrderPaid;
use App\Modules\Billing\Events\PaymentOrderReversed;
use App\Modules\LMS\Listeners\FulfillCoursePurchase;
use App\Modules\LMS\Listeners\RevokeCoursePurchase;
use Illuminate\Support\ServiceProvider;

class LMSModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app['events']->listen(PaymentOrderPaid::class, FulfillCoursePurchase::class);
        $this->app['events']->listen(PaymentOrderReversed::class, RevokeCoursePurchase::class);
    }
}
