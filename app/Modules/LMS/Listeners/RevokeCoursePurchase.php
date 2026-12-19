<?php

namespace App\Modules\LMS\Listeners;

use App\Models\Order;
use App\Modules\Billing\Events\PaymentOrderReversed;
use App\Modules\LMS\Services\CoursePurchaseService;

class RevokeCoursePurchase
{
    public function handle(PaymentOrderReversed $event): void
    {
        $order = Order::findOrFail($event->orderId);

        if ($order->type === 'COURSE_PURCHASE') {
            app(CoursePurchaseService::class)->cancelForReversedOrder($order);
        }
    }
}
