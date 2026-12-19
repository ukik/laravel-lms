<?php

namespace App\Modules\Billing\Events;

class PaymentOrderReversed
{
    public function __construct(
        public readonly int $orderId,
        public readonly string $status
    ) {
    }
}
