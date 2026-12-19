<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Modules\LMS\Services\MidtransService;
use App\Modules\LMS\Services\PaymentFulfillmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MidtransWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        MidtransService $midtrans,
        PaymentFulfillmentService $fulfillment
    ): JsonResponse {
        $transaction = $midtrans->verifiedTransaction($request->all());

        $order = Order::where('order_number', $transaction['order_id'])->firstOrFail();
        $payment = $order->payments()->where('payment_method', 'MIDTRANS')->latest('id')->firstOrFail();

        if ((string) $transaction['gross_amount'] !== number_format((float) $order->total, 2, '.', '')
            || ($transaction['currency'] ?? 'IDR') !== $order->currency) {
            abort(422, 'Midtrans amount or currency does not match the order.');
        }

        $status = strtolower($transaction['transaction_status'] ?? '');
        $fraud = strtolower($transaction['fraud_status'] ?? '');
        $statusCode = (string) ($transaction['status_code'] ?? '');
        $fraudAccepted = $fraud === '' || $fraud === 'accept';
        $paid = $statusCode === '200'
            && $fraudAccepted
            && ($status === 'settlement' || ($status === 'capture' && $fraud === 'accept'));

        if ($paid) {
            $paidAt = isset($transaction['transaction_time'])
                ? Carbon::parse($transaction['transaction_time'], 'Asia/Jakarta')
                : now();

            if ($order->expires_at && $paidAt->gt($order->expires_at)) {
                DB::transaction(function () use ($payment, $transaction): void {
                    $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

                    if ($locked->status !== 'REFUND_REQUIRED') {
                        $locked->update([
                            'status' => 'REFUND_REQUIRED',
                            'gateway_payload' => [
                                'transaction_id' => $transaction['transaction_id'] ?? null,
                                'transaction_status' => $transaction['transaction_status'] ?? null,
                                'late_payment' => true,
                            ],
                        ]);

                        PaymentEvent::create([
                            'payment_id' => $locked->id,
                            'event' => 'LATE_MIDTRANS_PAYMENT_REFUND_REQUIRED',
                            'notes' => ['transaction_id' => $transaction['transaction_id'] ?? null],
                        ]);
                    }
                });

                return response()->json([
                    'success' => true,
                    'message' => 'Late payment flagged for manual reconciliation.',
                ]);
            }

            if (in_array($payment->status, ['REFUND_PENDING', 'REVIEW'], true)) {
                // Keep refund/chargeback cases in reconciliation until Midtrans confirms the final state.
                return response()->json(['success' => true]);
            }

            $fulfillment->markPaid($payment, 'MIDTRANS', [
                'transaction_id' => $transaction['transaction_id'] ?? null,
                'payment_type' => $transaction['payment_type'] ?? null,
                'transaction_status' => $status,
                'fraud_status' => $fraud,
            ], $paidAt);

        } elseif ($status === 'cancel' && in_array($payment->status, ['REFUND_PENDING', 'REFUND_REQUIRED'], true)) {
            $fulfillment->markRefunded($payment, 'CANCELLED', [
                'transaction_id' => $transaction['transaction_id'] ?? null,
                'transaction_status' => $status,
            ]);

        } elseif (in_array($status, ['expire', 'cancel', 'deny'], true)) {
            DB::transaction(function () use ($payment, $status, $transaction): void {
                $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

                if ($locked->status === 'PENDING') {
                    $paymentStatus = match ($status) {
                        'expire' => 'EXPIRED',
                        'cancel' => 'CANCELLED',
                        default => 'FAILED',
                    };

                    $locked->update(['status' => $paymentStatus]);
                    $locked->order()->update(['status' => $paymentStatus]);
                    $locked->order->invoice()->update(['status' => 'VOID']);

                    PaymentEvent::create([
                        'payment_id' => $locked->id,
                        'event' => 'MIDTRANS_' . $paymentStatus,
                        'notes' => ['transaction_id' => $transaction['transaction_id'] ?? null],
                    ]);
                }
            });

        } elseif (in_array($status, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true)) {
            $refundConfirmed = ! empty($transaction['bank_confirmed_at'])
                || collect($transaction['refunds'] ?? [])->contains(fn ($refund) => ! empty($refund['bank_confirmed_at']));

            $gatewaySnapshot = [
                'transaction_id' => $transaction['transaction_id'] ?? null,
                'transaction_status' => $status,
                'payment_type' => $transaction['payment_type'] ?? null,
                'refund_amount' => $transaction['refund_amount'] ?? null,
                'chargeback_amount' => $transaction['chargeback_amount'] ?? null,
                'refunds' => collect($transaction['refunds'] ?? [])->map(fn ($refund) => [
                    'refund_chargeback_id' => $refund['refund_chargeback_id'] ?? null,
                    'refund_amount' => $refund['refund_amount'] ?? null,
                    'refund_key' => $refund['refund_key'] ?? null,
                    'refund_method' => $refund['refund_method'] ?? null,
                    'bank_confirmed_at' => $refund['bank_confirmed_at'] ?? null,
                ])->values()->all(),
                'bank_confirmed_at' => $transaction['bank_confirmed_at'] ?? null,
            ];

            if ($status === 'refund' && $refundConfirmed) {
                $fulfillment->markRefunded($payment, 'REFUNDED', $gatewaySnapshot);
            } else {
                DB::transaction(function () use ($payment, $status, $transaction, $gatewaySnapshot): void {
                    $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

                    // Do not downgrade a terminal operator-confirmed refund or chargeback on webhook retries.
                    if (in_array($locked->status, ['REFUNDED', 'CHARGEBACK'], true)) {
                        return;
                    }

                    $newStatus = $status === 'refund' ? 'REFUND_PENDING' : 'REVIEW';
                    $previousLocalStatus = $locked->status;
                    $previousGatewayStatus = data_get($locked->gateway_payload, 'transaction_status');

                    $locked->update([
                        'status' => $newStatus,
                        'gateway_payload' => array_merge($locked->gateway_payload ?? [], $gatewaySnapshot),
                    ]);

                    // A local REVIEW status can represent different successive gateway events.
                    // Record each gateway-state transition instead of silently dropping chargeback updates.
                    if ($previousLocalStatus !== $newStatus || $previousGatewayStatus !== $status) {
                        PaymentEvent::create([
                            'payment_id' => $locked->id,
                            'event' => 'MIDTRANS_' . strtoupper($status),
                            'notes' => $gatewaySnapshot,
                        ]);
                    }
                });
            }
        }

        return response()->json(['success' => true]);
    }
}
