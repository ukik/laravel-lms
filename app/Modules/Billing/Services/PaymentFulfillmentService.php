<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Order;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentFulfillmentService
{
    public function markPaymentReversed(Payment $payment, string $status = 'REFUNDED', array $payload = []): Payment
    {
        $payment = DB::transaction(function () use ($payment, $status, $payload): Payment {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();

            // A confirmed full refund or chargeback is terminal; stale webhook retries cannot overwrite it.
            if (in_array($payment->status, ['REFUNDED', 'CHARGEBACK'], true)) {
                return $payment->fresh(['order']);
            }

            if ($payment->status !== $status) {
                $payment->update([
                    'status' => $status,
                    'gateway_payload' => $payload ?: $payment->gateway_payload,
                ]);

                $orderStatus = match ($status) {
                    'CANCELLED' => 'CANCELLED',
                    'CHARGEBACK' => 'CHARGEBACK',
                    default => 'REFUNDED',
                };
                $invoiceStatus = $status === 'CANCELLED' ? 'VOID' : $orderStatus;
                $order->update(['status' => $orderStatus]);
                $order->invoice()->update(['status' => $invoiceStatus]);

                if ($order->type === 'ORGANIZATION_SUBSCRIPTION') {
                    // Expire the affected subscription until an operator reviews the remaining paid period.
                    $subscription = \App\Modules\Billing\Models\OrganizationSubscription::where('order_id', $order->id)
                        ->lockForUpdate()
                        ->first();

                    if ($subscription) {
                        $subscription->update([
                            'status' => 'EXPIRED',
                            'ends_at' => now(),
                            'scheduled_plan_id' => null,
                            'change_effective_at' => null,
                        ]);
                    }
                }

                PaymentEvent::create([
                    'payment_id' => $payment->id,
                    'actor_id' => auth()->id(),
                    'event' => match ($status) {
                        'CANCELLED' => 'PAYMENT_CANCELLED',
                        'CHARGEBACK' => 'PAYMENT_CHARGEBACK',
                        default => 'PAYMENT_REFUNDED',
                    },
                    'notes' => $payload,
                ]);
            }

            return $payment->fresh(['order']);
        });

        return $payment;
    }


    public function markPaid(Payment $payment, string $source, array $payload = [], ?Carbon $paidAt = null): Payment
    {
        $payment = DB::transaction(function () use ($payment, $source, $payload, $paidAt): Payment {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();

            // Legacy non-subscription orders are retained for audit, never fulfilled as LMS products.
            if ($order->type !== 'ORGANIZATION_SUBSCRIPTION') {
                if ($payment->status !== 'PAID' && data_get($payment->gateway_payload, 'unsupported_order_type') !== $order->type) {
                    $payment->update([
                        'status' => 'REVIEW',
                        'gateway_payload' => [
                            ...(array) ($payment->gateway_payload ?? []),
                            'unsupported_order_type' => $order->type,
                            'reported_source' => $source,
                            'provider_notification' => $payload,
                        ],
                    ]);

                    PaymentEvent::create([
                        'payment_id' => $payment->id,
                        'actor_id' => null,
                        'event' => 'UNSUPPORTED_ORDER_PAYMENT_RECORDED',
                        'notes' => [
                            'order_type' => $order->type,
                            'source' => $source,
                        ],
                    ]);
                }

                return $payment->fresh(['order']);
            }

            if ($payment->status !== 'PAID') {
                $fulfillmentAt = $paidAt ?? ($source === 'MANUAL' ? $payment->submitted_at : null);
                $wasPaidBeforeExpiry = $fulfillmentAt && $order->expires_at && $fulfillmentAt->lte($order->expires_at);

                if (! $order->isPayable() && ! $wasPaidBeforeExpiry) {
                    throw ValidationException::withMessages([
                        'order' => 'This order has expired and cannot be fulfilled.',
                    ]);
                }

                if (! in_array($payment->status, ['PENDING', 'REVIEW', 'APPROVED'], true)) {
                    throw ValidationException::withMessages([
                        'payment' => 'This payment is not eligible for fulfillment.',
                    ]);
                }

                $payment->update([
                    'status' => 'PAID',
                    'paid_at' => $fulfillmentAt ?? now(),
                    'gateway_payload' => $payload ?: $payment->gateway_payload,
                    'reviewed_by' => $source === 'MANUAL' ? auth()->id() : $payment->reviewed_by,
                    'reviewed_at' => $source === 'MANUAL' ? now() : $payment->reviewed_at,
                ]);

                $order->update(['status' => 'PAID', 'paid_at' => $fulfillmentAt ?? now()]);
                $order->invoice()->update(['status' => 'PAID', 'paid_at' => $fulfillmentAt ?? now()]);

                PaymentEvent::create([
                    'payment_id' => $payment->id,
                    'actor_id' => $source === 'MANUAL' ? auth()->id() : null,
                    'event' => 'PAYMENT_PAID',
                    'notes' => ['source' => $source],
                ]);
            }

            // Fulfill the owning domain inside the same transaction. A failure rolls
            // payment state back so a gateway retry or manual re-review can safely retry.
            $order = $payment->fresh(['order.items', 'order.invoice'])->order;

            if ($order->type === 'ORGANIZATION_SUBSCRIPTION') {
                app(SubscriptionService::class)->activateFromPaidOrder($order);
            }

            return $payment->fresh(['order.items', 'order.invoice']);
        });

        return $payment->fresh(['order']);
    }


    public function reconcileMidtrans(
        Payment $payment,
        string $outcome,
        string $reason,
        string $reference,
        ?float $chargebackAmount = null
    ): Payment {
        return DB::transaction(function () use ($payment, $outcome, $reason, $reference, $chargebackAmount): Payment {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($locked->order_id)->lockForUpdate()->firstOrFail();
            $gatewayStatus = strtolower((string) data_get($locked->gateway_payload, 'transaction_status'));

            abort_unless(
                $locked->payment_method === 'MIDTRANS'
                    && $locked->status === 'REVIEW'
                    && $order->type === 'ORGANIZATION_SUBSCRIPTION'
                    && $order->status === 'PAID',
                409,
                'Payment is not awaiting chargeback reconciliation.'
            );

            if ($outcome === 'PARTIAL_CHARGEBACK_RECORDED') {
                abort_unless($gatewayStatus === 'partial_chargeback', 409, 'Midtrans has not reported a partial chargeback.');
                $gatewayAmount = (float) data_get($locked->gateway_payload, 'chargeback_amount', 0);
                abort_unless(
                    $chargebackAmount !== null
                        && $chargebackAmount > 0
                        && $chargebackAmount < (float) $locked->amount
                        && ($gatewayAmount <= 0 || $chargebackAmount <= $gatewayAmount),
                    422,
                    'Partial chargeback amount must be positive, below the payment amount, and within the gateway-reported amount.'
                );

                $record = [
                    'outcome' => $outcome,
                    'reason' => $reason,
                    'reference' => $reference,
                    'chargeback_amount' => number_format($chargebackAmount, 2, '.', ''),
                    'recorded_at' => now()->toISOString(),
                ];
                $payload = $locked->gateway_payload ?? [];
                $payload['operator_reconciliation'] = $record;
                $locked->update(['gateway_payload' => $payload]);
                PaymentEvent::create([
                    'payment_id' => $locked->id,
                    'event' => 'MIDTRANS_PARTIAL_CHARGEBACK_RECONCILED',
                    'notes' => $record,
                ]);

                return $locked->fresh(['order']);
            }

            if ($outcome === 'CHARGEBACK_CONFIRMED') {
                abort_unless($gatewayStatus === 'chargeback', 409, 'Midtrans has not reported a full chargeback.');
                return $this->markPaymentReversed($locked, 'CHARGEBACK', [
                    'source' => 'MIDTRANS_OPERATOR_RECONCILIATION',
                    'reason' => $reason,
                    'chargeback_reference' => $reference,
                ]);
            }

            abort(422, 'Unsupported chargeback reconciliation outcome.');
        });
    }

}
