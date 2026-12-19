<?php

namespace App\Modules\LMS\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentFulfillmentService
{
    public function markRefunded(Payment $payment, string $status = 'REFUNDED', array $payload = []): Payment
    {
        return DB::transaction(function () use ($payment, $status, $payload): Payment {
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
                    $subscription = \App\Models\OrganizationSubscription::where('order_id', $order->id)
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
                } elseif ($order->type === 'COURSE_PURCHASE') {
                    $item = $order->items()->where('item_type', 'COURSE')->first();

                    if ($item) {
                        \App\Models\CourseEnrollment::where('organization_id', $order->organization_id)
                            ->where('course_id', $item->item_id)
                            ->where('user_id', $order->user_id)
                            ->update([
                                'status' => 'CANCELLED',
                                'completed_at' => null,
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
    }


    public function reconcileMidtrans(
        Payment $payment,
        string $outcome,
        string $reason,
        string $reference,
        ?float $refundAmount = null
    ): Payment {
        return DB::transaction(function () use ($payment, $outcome, $reason, $reference, $refundAmount): Payment {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($locked->order_id)->lockForUpdate()->firstOrFail();

            $allowedStatuses = $outcome === 'EXTERNAL_REFUND_CONFIRMED'
                ? ['REFUND_PENDING', 'REFUND_REQUIRED']
                : ['REVIEW'];
            abort_unless($locked->payment_method === 'MIDTRANS' && in_array($locked->status, $allowedStatuses, true), 409, 'Payment is not awaiting this Midtrans reconciliation action.');

            $gatewayStatus = strtolower((string) data_get($locked->gateway_payload, 'transaction_status'));

            if ($outcome === 'PARTIAL_REFUND_RECORDED') {
                abort_unless($gatewayStatus === 'partial_refund', 409, 'Midtrans has not reported a partial refund for this payment.');
                $gatewayRefundAmount = (float) data_get($locked->gateway_payload, 'refund_amount', 0);
                abort_unless(
                    $refundAmount !== null
                        && $refundAmount > 0
                        && $refundAmount < (float) $locked->amount
                        && $refundAmount <= $gatewayRefundAmount,
                    422,
                    'Partial refund amount must be positive, below the original payment, and no greater than the amount reported by Midtrans.'
                );

                $reconciliation = [
                    'outcome' => $outcome,
                    'reason' => $reason,
                    'reference' => $reference,
                    'refund_amount' => number_format($refundAmount, 2, '.', ''),
                    'actor_id' => auth()->id(),
                    'recorded_at' => now()->toIso8601String(),
                ];

                $payload = $locked->gateway_payload ?? [];
                $payload['operator_reconciliation'] = $reconciliation;
                $locked->update(['gateway_payload' => $payload]);

                PaymentEvent::create([
                    'payment_id' => $locked->id,
                    'actor_id' => auth()->id(),
                    'event' => 'MIDTRANS_PARTIAL_REFUND_RECONCILED',
                    'notes' => $reconciliation,
                ]);

                return $locked->fresh(['order', 'events']);
            }

            if ($outcome === 'EXTERNAL_REFUND_CONFIRMED') {
                abort_unless(
                    $gatewayStatus === 'settlement'
                        && (float) data_get($locked->gateway_payload, 'refund_amount', 0) <= 0,
                    409,
                    'External full-refund confirmation is only available when Midtrans still reports an unrefunded settlement.'
                );

                return $this->markRefunded($locked, 'REFUNDED', [
                    'transaction_status' => $gatewayStatus,
                    'source' => 'EXTERNAL_MANUAL_REFUND',
                    'reason' => $reason,
                    'refund_reference' => $reference,
                ]);
            }

            if ($outcome === 'PARTIAL_CHARGEBACK_RECORDED') {
                abort_unless($gatewayStatus === 'partial_chargeback', 409, 'Midtrans has not reported a partial chargeback for this payment.');
                $gatewayChargebackAmount = (float) data_get($locked->gateway_payload, 'chargeback_amount', 0);
                abort_unless(
                    $refundAmount !== null
                        && $refundAmount > 0
                        && $refundAmount < (float) $locked->amount
                        && ($gatewayChargebackAmount <= 0 || $refundAmount <= $gatewayChargebackAmount),
                    422,
                    'Partial chargeback amount must be positive, below the original payment, and within the amount reported by Midtrans when available.'
                );

                $reconciliation = [
                    'outcome' => $outcome,
                    'reason' => $reason,
                    'reference' => $reference,
                    'chargeback_amount' => number_format($refundAmount, 2, '.', ''),
                    'actor_id' => auth()->id(),
                    'recorded_at' => now()->toIso8601String(),
                ];

                $payload = $locked->gateway_payload ?? [];
                $payload['operator_reconciliation'] = $reconciliation;
                $locked->update(['gateway_payload' => $payload]);

                PaymentEvent::create([
                    'payment_id' => $locked->id,
                    'actor_id' => auth()->id(),
                    'event' => 'MIDTRANS_PARTIAL_CHARGEBACK_RECONCILED',
                    'notes' => $reconciliation,
                ]);

                return $locked->fresh(['order', 'events']);
            }

            if ($outcome === 'FULL_REFUND_CONFIRMED') {
                abort_unless($gatewayStatus === 'refund', 409, 'Midtrans has not reported a full refund for this payment.');
                return $this->markRefunded($locked, 'REFUNDED', [
                    'transaction_status' => $gatewayStatus,
                    'source' => 'MIDTRANS_OPERATOR_RECONCILIATION',
                    'reason' => $reason,
                    'refund_reference' => $reference,
                ]);
            }

            if ($outcome === 'CHARGEBACK_CONFIRMED') {
                abort_unless($gatewayStatus === 'chargeback', 409, 'Midtrans has not reported a chargeback for this payment.');
                return $this->markRefunded($locked, 'CHARGEBACK', [
                    'transaction_status' => $gatewayStatus,
                    'source' => 'MIDTRANS_OPERATOR_RECONCILIATION',
                    'reason' => $reason,
                    'chargeback_reference' => $reference,
                ]);
            }

            abort(422, 'Unsupported Midtrans reconciliation outcome.');
        });
    }

    public function markPaid(Payment $payment, string $source, array $payload = [], ?Carbon $paidAt = null): Payment
    {
        $payment = DB::transaction(function () use ($payment, $source, $payload, $paidAt): Payment {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();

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

            // Keep payment state and purchased access in one transaction. If activation
            // fails, the PAID transition rolls back and the payment remains retryable.
            $order = $order->fresh(['items', 'invoice']);

            if ($order->type === 'ORGANIZATION_SUBSCRIPTION') {
                app(SubscriptionService::class)->activateFromPaidOrder($order);
            } elseif ($order->type === 'COURSE_PURCHASE') {
                app(CoursePurchaseService::class)->activateFromPaidOrder($order);
            }

            return $payment->fresh(['order']);
        });

        return $payment;
    }
}
