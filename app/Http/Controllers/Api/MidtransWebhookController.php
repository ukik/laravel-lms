<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Services\MidtransService;
use App\Services\PaymentFulfillmentService;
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
                DB::transaction(function () use ($payment, $status): void {
                    $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

                    if ($locked->status === 'REFUND_PENDING') {
                        $locked->update(['status' => 'PAID']);
                        PaymentEvent::create([
                            'payment_id' => $locked->id,
                            'event' => 'MIDTRANS_REFUND_NOT_CONFIRMED',
                            'notes' => ['transaction_status' => $status],
                        ]);
                    }
                });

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

        } elseif (in_array($status, ['refund', 'partial_refund', 'chargeback'], true)) {
            $refundConfirmed = ! empty($transaction['bank_confirmed_at'])
                || collect($transaction['refunds'] ?? [])->contains(fn ($refund) => ! empty($refund['bank_confirmed_at']));

            if ($status === 'refund' && $refundConfirmed) {
                $fulfillment->markRefunded($payment, 'REFUNDED', [
                    'transaction_id' => $transaction['transaction_id'] ?? null,
                    'transaction_status' => $status,
                ]);
            } else {
                DB::transaction(function () use ($payment, $status, $transaction): void {
                    $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
                    $newStatus = $status === 'refund' ? 'REFUND_PENDING' : 'REVIEW';

                    if ($locked->status !== $newStatus) {
                        $locked->update(['status' => $newStatus]);

                        PaymentEvent::create([
                            'payment_id' => $locked->id,
                            'event' => 'MIDTRANS_' . strtoupper($status),
                            'notes' => ['transaction_id' => $transaction['transaction_id'] ?? null],
                        ]);
                    }
                });
            }
        }

        return response()->json(['success' => true]);
    }
}
