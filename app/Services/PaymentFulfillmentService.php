<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentFulfillmentService
{
    public function markPaid(Payment $payment, string $source, array $payload = [], ?Carbon $paidAt = null): Payment
    {
        $payment = DB::transaction(function () use ($payment, $source, $payload, $paidAt): Payment {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();

            if ($payment->status !== 'PAID') {
                $wasPaidBeforeExpiry = $paidAt && $order->expires_at && $paidAt->lte($order->expires_at);

                if (! $order->isPayable() && ! $wasPaidBeforeExpiry) {
                    throw ValidationException::withMessages([
                        'order' => 'This order has expired and cannot be fulfilled.',
                    ]);
                }

                if (! in_array($payment->status, ['PENDING', 'REVIEW'], true)) {
                    throw ValidationException::withMessages([
                        'payment' => 'This payment is not eligible for fulfillment.',
                    ]);
                }

                $payment->update([
                    'status' => 'PAID',
                    'paid_at' => $paidAt ?? now(),
                    'gateway_payload' => $payload ?: $payment->gateway_payload,
                    'reviewed_by' => $source === 'MANUAL' ? auth()->id() : $payment->reviewed_by,
                    'reviewed_at' => $source === 'MANUAL' ? now() : $payment->reviewed_at,
                ]);

                $order->update(['status' => 'PAID', 'paid_at' => $paidAt ?? now()]);
                $order->invoice()->update(['status' => 'PAID', 'paid_at' => $paidAt ?? now()]);

                PaymentEvent::create([
                    'payment_id' => $payment->id,
                    'actor_id' => $source === 'MANUAL' ? auth()->id() : null,
                    'event' => 'PAYMENT_PAID',
                    'notes' => ['source' => $source],
                ]);
            }

            return $payment->fresh(['order.items', 'order.invoice']);
        });

        // Both payment methods share the same idempotent fulfillment services.
        $order = $payment->order;

        if ($order->type === 'ORGANIZATION_SUBSCRIPTION') {
            app(SubscriptionService::class)->activateFromPaidOrder($order);
        } elseif ($order->type === 'COURSE_PURCHASE') {
            app(CoursePurchaseService::class)->activateFromPaidOrder($order);
        }

        return $payment->fresh(['order']);
    }
}
