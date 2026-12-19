<?php

namespace App\Modules\LMS\Listeners;

use App\Models\Order;
use App\Modules\Billing\Events\PaymentOrderPaid;
use App\Modules\LMS\Services\CoursePurchaseService;

class FulfillCoursePurchase
{
    public function handle(PaymentOrderPaid $event): void
    {
        $order = Order::findOrFail($event->orderId);

        if ($order->type === 'COURSE_PURCHASE') {
            app(CoursePurchaseService::class)->activateFromPaidOrder($order);
        }
    }
}
