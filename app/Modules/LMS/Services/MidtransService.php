<?php

namespace App\Modules\LMS\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MidtransService
{
    public function createSnapTransaction(Order $order): array
    {
        $serverKey = config('lms.midtrans.server_key');

        if (! $serverKey) {
            throw new RuntimeException('MIDTRANS_SERVER_KEY is not configured.');
        }

        if ($order->currency !== 'IDR' || (float) $order->total < 1 || (float) $order->total !== (float) (int) $order->total) {
            throw ValidationException::withMessages([
                'payment' => 'Midtrans Snap MVP accepts whole-number IDR amounts only.',
            ]);
        }

        $user = $order->user;
        $items = $order->items->map(fn ($item) => [
            'id' => (string) $item->item_id,
            'price' => (int) $item->unit_price,
            'quantity' => (int) $item->quantity,
            'name' => Str::limit($item->name, 50, ''),
        ])->values()->all();

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(20)
            ->post(config('lms.midtrans.snap_url'), [
                'transaction_details' => [
                    'order_id' => $order->order_number,
                    'gross_amount' => (int) $order->total,
                ],
                'item_details' => $items,
                'customer_details' => [
                    'first_name' => $user->name,
                    'email' => $user->email,
                ],
                'expiry' => [
                    'unit' => 'hour',
                    'duration' => (int) max(1, now()->diffInHours($order->expires_at)),
                ],
            ]);

        if (! $response->successful() || ! $response->json('token') || ! $response->json('redirect_url')) {
            throw new RuntimeException('Midtrans rejected the payment transaction request (HTTP ' . $response->status() . ').');
        }

        return [
            'token' => $response->json('token'),
            'redirect_url' => $response->json('redirect_url'),
        ];
    }

    public function refund(\App\Models\Payment $payment, string $reason): array
    {
        $serverKey = config('lms.midtrans.server_key');

        if (! $serverKey) {
            throw new RuntimeException('MIDTRANS_SERVER_KEY is not configured.');
        }

        $order = $payment->order;
        $statusLookupId = data_get($payment->gateway_payload, 'transaction_id') ?: $order->order_number;
        $statusResponse = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->get(config('lms.midtrans.api_url') . '/v2/' . rawurlencode($statusLookupId) . '/status');

        if (! $statusResponse->successful()) {
            throw new RuntimeException('Unable to retrieve Midtrans status before refund.');
        }

        $transaction = $statusResponse->json();
        $transactionStatus = strtolower($transaction['transaction_status'] ?? '');
        $reference = $transaction['transaction_id'] ?? $order->order_number;
        $expectedAmount = number_format((float) $order->total, 2, '.', '');
        $gatewayAmount = number_format((float) ($transaction['gross_amount'] ?? 0), 2, '.', '');

        if (($transaction['order_id'] ?? null) !== $order->order_number
            || $gatewayAmount !== $expectedAmount
            || ($transaction['currency'] ?? 'IDR') !== $order->currency) {
            throw ValidationException::withMessages([
                'payment' => 'Midtrans transaction identity, amount, or currency does not match the local order.',
            ]);
        }

        // Midtrans requires cancellation for pending/capture/authorize transactions;
        // only settled transactions without a previous refund can use the refund endpoint.
        if (in_array($transactionStatus, ['pending', 'capture', 'authorize'], true)) {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(20)
                ->post(config('lms.midtrans.api_url') . '/v2/' . rawurlencode($order->order_number) . '/cancel');
        } elseif ($transactionStatus === 'settlement') {
            abort_unless((float) ($transaction['refund_amount'] ?? 0) <= 0, 409, 'This Midtrans transaction already has a recorded refund; reconcile it instead of issuing another full refund.');
            $supportedRefundTypes = ['credit_card', 'gopay', 'shopeepay', 'dana', 'ovo', 'qris', 'kredivo', 'akulaku'];
            $paymentType = strtolower($transaction['payment_type'] ?? '');

            if (! in_array($paymentType, $supportedRefundTypes, true)) {
                throw ValidationException::withMessages([
                    'payment' => 'This Midtrans payment channel must be refunded manually from the Midtrans dashboard.',
                ]);
            }

            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(20)
                ->post(config('lms.midtrans.api_url') . '/v2/' . rawurlencode($reference) . '/refund', [
                    'refund_key' => 'LMS-REFUND-' . $payment->id,
                    'reason' => Str::limit($reason, 255, ''),
                ]);
        } else {
            throw ValidationException::withMessages([
                'payment' => 'The Midtrans transaction is not in a refundable or cancellable state.',
            ]);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Midtrans rejected the refund/cancellation request (HTTP ' . $response->status() . ').');
        }

        $result = $response->json();
        if ((string) ($result['status_code'] ?? '') !== '200'
            || (($result['order_id'] ?? null) && $result['order_id'] !== $order->order_number)) {
            throw new RuntimeException('Midtrans returned an unconfirmed or mismatched refund/cancellation response.');
        }

        return $result;
    }

    public function verifiedTransaction(array $notification): array
    {
        $signatureKey = config('lms.midtrans.signature_key');
        $serverKey = config('lms.midtrans.server_key');

        if (! $signatureKey || ! $serverKey) {
            throw new RuntimeException('Midtrans server/signature credentials are not configured.');
        }

        $orderId = (string) ($notification['order_id'] ?? '');
        $statusCode = (string) ($notification['status_code'] ?? '');
        $grossAmount = (string) ($notification['gross_amount'] ?? '');
        $signature = (string) ($notification['signature_key'] ?? '');

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $signatureKey);

        if (! $orderId || ! $signature || ! hash_equals($expected, $signature)) {
            throw ValidationException::withMessages(['signature' => 'Invalid Midtrans notification signature.']);
        }

        // DANA and ShopeePay status lookups require the Midtrans transaction ID.
        $statusLookupId = $notification['transaction_id'] ?? $orderId;
        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->get(config('lms.midtrans.api_url') . '/v2/' . rawurlencode($statusLookupId) . '/status');

        if (! $response->successful()) {
            throw new RuntimeException('Unable to verify the Midtrans transaction status.');
        }

        $transaction = $response->json();

        $merchantId = config('lms.midtrans.merchant_id');

        if (($transaction['order_id'] ?? null) !== $orderId
            || (isset($notification['transaction_id']) && ($transaction['transaction_id'] ?? null) !== $notification['transaction_id'])
            || (string) ($transaction['gross_amount'] ?? '') !== $grossAmount
            || ($merchantId && ($transaction['merchant_id'] ?? null) !== $merchantId)) {
            throw ValidationException::withMessages(['transaction' => 'Midtrans transaction details do not match the notification.']);
        }

        return $transaction;
    }
}
