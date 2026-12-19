<?php

namespace App\Modules\Billing\Events;

class PaymentOrderPaid
{
    public function __construct(public readonly int $orderId)
    {
    }
}
