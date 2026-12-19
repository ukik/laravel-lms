<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MidtransService
{
    public function createSnapTransaction(Order $order): array
    {
        $serverKey = config('billing.midtrans.server_key');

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
            ->post(config('billing.midtrans.snap_url'), [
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

    public function verifiedTransaction(array $notification): array
    {
        $signatureKey = config('billing.midtrans.signature_key');
        $serverKey = config('billing.midtrans.server_key');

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
            ->get(config('billing.midtrans.api_url') . '/v2/' . rawurlencode($statusLookupId) . '/status');

        if (! $response->successful()) {
            throw new RuntimeException('Unable to verify the Midtrans transaction status.');
        }

        $transaction = $response->json();

        $merchantId = config('billing.midtrans.merchant_id');

        if (($transaction['order_id'] ?? null) !== $orderId
            || (isset($notification['transaction_id']) && ($transaction['transaction_id'] ?? null) !== $notification['transaction_id'])
            || (string) ($transaction['gross_amount'] ?? '') !== $grossAmount
            || ($merchantId && ($transaction['merchant_id'] ?? null) !== $merchantId)) {
            throw ValidationException::withMessages(['transaction' => 'Midtrans transaction details do not match the notification.']);
        }

        return $transaction;
    }
}
