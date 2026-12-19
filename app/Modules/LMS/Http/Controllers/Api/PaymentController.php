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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function initialize(Request $request, Order $order, MidtransService $midtrans): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');

        abort_unless(
            (int) $order->organization_id === (int) $organization->id
                && (int) $order->user_id === (int) $request->user()->id,
            404
        );

        if ($order->type === 'ORGANIZATION_SUBSCRIPTION') {
            abort_unless($request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']), 403);
        } else {
            abort_unless($request->user()->hasOrganizationRole($organization->id, ['STUDENT']), 403);
        }

        abort_unless($order->isPayable(), 422, 'This order has expired or is no longer payable.');

        $data = $request->validate([
            'payment_method' => ['required', 'in:MIDTRANS,MANUAL'],
        ]);

        $payment = $order->payments()->latest('id')->firstOrFail();
        abort_unless(in_array($payment->status, ['PENDING', 'REJECTED'], true), 409, 'This payment cannot be initialized.');

        if ($payment->payment_method && $payment->payment_method !== $data['payment_method']) {
            abort(409, 'The payment method has already been selected for this order.');
        }

        if ($data['payment_method'] === 'MANUAL' && $order->currency !== 'IDR') {
            throw ValidationException::withMessages(['payment_method' => ['Manual bank transfer currently supports IDR orders only.']]);
        }

        if ($data['payment_method'] === 'MIDTRANS') {
            if ($payment->payment_method === 'MIDTRANS' && data_get($payment->gateway_payload, 'snap_token')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Existing Midtrans payment transaction.',
                    'data' => [
                        'order' => $order->order_number,
                        'payment_method' => 'MIDTRANS',
                        'snap_token' => data_get($payment->gateway_payload, 'snap_token'),
                        'redirect_url' => data_get($payment->gateway_payload, 'redirect_url'),
                    ],
                ]);
            }
            $transaction = $midtrans->createSnapTransaction($order->load(['user', 'items']));
            $payment->update([
                'gateway' => 'MIDTRANS',
                'payment_method' => 'MIDTRANS',
                'gateway_reference' => $order->order_number,
                'status' => 'PENDING',
                'proof_path' => null,
                'transfer_reference' => null,
                'rejection_reason' => null,
                'gateway_payload' => ['snap_token' => $transaction['token'], 'redirect_url' => $transaction['redirect_url']],
            ]);

            PaymentEvent::create([
                'payment_id' => $payment->id,
                'actor_id' => $request->user()->id,
                'event' => 'MIDTRANS_TRANSACTION_CREATED',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Midtrans payment transaction created.',
                'data' => [
                    'order' => $order->order_number,
                    'payment_method' => 'MIDTRANS',
                    'snap_token' => $transaction['token'],
                    'redirect_url' => $transaction['redirect_url'],
                ],
            ]);
        }

        $settings = $organization->settings ?? [];
        $accounts = $order->type === 'ORGANIZATION_SUBSCRIPTION'
            ? config('lms.payments.platform_bank_accounts', [])
            : data_get($settings, 'billing.bank_accounts', []);

        $accounts = collect($accounts)->filter(fn ($account) => is_array($account) && (bool) ($account['is_active'] ?? true))->values();

        if ($accounts->isEmpty()) {
            throw ValidationException::withMessages([
                'payment_method' => ['No active bank transfer account is configured for this payment recipient.'],
            ]);
        }

        $payment->update([
            'gateway' => 'MANUAL',
            'payment_method' => 'MANUAL',
            'status' => 'PENDING',
            'gateway_reference' => null,
            'proof_path' => null,
            'transfer_reference' => null,
            'submitted_at' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'rejection_reason' => null,
            'gateway_payload' => null,
        ]);

        PaymentEvent::create([
            'payment_id' => $payment->id,
            'actor_id' => $request->user()->id,
            'event' => 'MANUAL_PAYMENT_SELECTED',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Transfer the exact invoice amount and upload the payment proof.',
            'data' => [
                'order' => $order->order_number,
                'payment_method' => 'MANUAL',
                'amount' => $order->total,
                'currency' => $order->currency,
                'expires_at' => $order->expires_at,
                'bank_accounts' => $accounts,
            ],
        ]);
    }

    public function submitProof(Request $request, Payment $payment): JsonResponse
    {
        $order = $payment->order()->firstOrFail();

        $organization = $request->attributes->get('activeOrganization');
        abort_unless($organization && (int) $order->organization_id === (int) $organization->id, 404);
        abort_unless((int) $order->user_id === (int) $request->user()->id, 404);
        abort_unless($payment->payment_method === 'MANUAL', 422, 'This payment does not use manual transfer.');
        abort_unless(in_array($payment->status, ['PENDING', 'REJECTED'], true), 409, 'This payment is not awaiting proof.');
        abort_unless($order->isPayable(), 422, 'This order has expired.');

        $data = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:' . config('lms.payments.max_proof_kb', 5120)],
            'transfer_reference' => ['nullable', 'string', 'max:120'],
        ]);

        $disk = config('lms.payments.proof_disk', 'local');
        $path = $data['proof']->store('payment-proofs/' . $order->order_number, $disk);

        if (! $path) {
            throw ValidationException::withMessages(['proof' => 'Bukti pembayaran gagal disimpan. Silakan coba kembali.']);
        }

        try {
            $oldProofPath = DB::transaction(function () use ($request, $payment, $data, $path): ?string {
                $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
                $lockedOrder = Order::whereKey($locked->order_id)->lockForUpdate()->firstOrFail();

                abort_unless($locked->payment_method === 'MANUAL' && in_array($locked->status, ['PENDING', 'REJECTED'], true), 409);
                abort_unless($lockedOrder->isPayable(), 422, 'This order has expired.');

                $oldProofPath = $locked->proof_path;
                $locked->update([
                    'proof_path' => $path,
                    'transfer_reference' => $data['transfer_reference'] ?? null,
                    'submitted_at' => now(),
                    'status' => 'REVIEW',
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'rejection_reason' => null,
                ]);

                PaymentEvent::create([
                    'payment_id' => $locked->id,
                    'actor_id' => $request->user()->id,
                    'event' => 'MANUAL_PROOF_SUBMITTED',
                ]);

                return $oldProofPath;
            });
        } catch (\Throwable $exception) {
            Storage::disk($disk)->delete($path);
            throw $exception;
        }

        // Delete the previous proof only after the new proof and its audit event are committed.
        if ($oldProofPath && $oldProofPath !== $path) {
            Storage::disk($disk)->delete($oldProofPath);
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment proof submitted and is waiting for admin review.',
            'data' => $payment->fresh(['order']),
        ], 201);
    }

    public function organizationQueue(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_unless($request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']), 403);

        $payments = Payment::where('payment_method', 'MANUAL')
            ->where('status', 'REVIEW')
            ->whereHas('order', fn ($query) => $query
                ->where('organization_id', $organization->id)
                ->where('type', 'COURSE_PURCHASE'))
            ->with(['order.user', 'order.invoice', 'events.actor'])
            ->latest('submitted_at')
            ->paginate(20);

        return response()->json(['success' => true, 'data' => $payments]);
    }

    public function adminQueue(Request $request): JsonResponse
    {
        $this->ensureSuperadmin($request);

        $payments = Payment::where('payment_method', 'MANUAL')
            ->where('status', 'REVIEW')
            ->whereHas('order', fn ($query) => $query->where('type', 'ORGANIZATION_SUBSCRIPTION'))
            ->with(['order.organization', 'order.user', 'order.invoice', 'events.actor'])
            ->latest('submitted_at')
            ->paginate(20);

        return response()->json(['success' => true, 'data' => $payments]);
    }

    public function organizationApprove(Request $request, Payment $payment, PaymentFulfillmentService $fulfillment): JsonResponse
    {
        return $this->review($request, $payment, 'ORGANIZATION', true, null, $fulfillment);
    }

    public function organizationReject(Request $request, Payment $payment): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        return $this->review($request, $payment, 'ORGANIZATION', false, $data['reason']);
    }

    public function adminApprove(Request $request, Payment $payment, PaymentFulfillmentService $fulfillment): JsonResponse
    {
        $this->ensureSuperadmin($request);
        return $this->review($request, $payment, 'PLATFORM', true, null, $fulfillment);
    }

    public function adminReject(Request $request, Payment $payment): JsonResponse
    {
        $this->ensureSuperadmin($request);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        return $this->review($request, $payment, 'PLATFORM', false, $data['reason']);
    }

    private function review(
        Request $request,
        Payment $payment,
        string $scope,
        bool $approve,
        ?string $reason,
        ?PaymentFulfillmentService $fulfillment = null
    ): JsonResponse {
        $payment = DB::transaction(function () use ($request, $payment, $scope, $approve, $reason): Payment {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();

            abort_unless($payment->payment_method === 'MANUAL' && $payment->status === 'REVIEW', 409, 'Payment is not awaiting manual review.');
            abort_if((int) $order->user_id === (int) $request->user()->id, 403, 'A payer cannot review their own payment.');
            $submittedBeforeExpiry = $payment->submitted_at
                && $order->expires_at
                && $payment->submitted_at->lte($order->expires_at);

            abort_unless(
                $order->isPayable() || $submittedBeforeExpiry,
                422,
                'Payment proof must be submitted before the order expires.'
            );

            if ($scope === 'PLATFORM') {
                abort_unless($order->type === 'ORGANIZATION_SUBSCRIPTION', 403);
            } else {
                $organization = $request->attributes->get('activeOrganization');
                abort_unless(
                    $organization
                        && (int) $organization->id === (int) $order->organization_id
                        && $order->type === 'COURSE_PURCHASE'
                        && $request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']),
                    403
                );
            }

            $payment->update([
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'rejection_reason' => $approve ? null : $reason,
                'status' => $approve ? 'REVIEW' : 'REJECTED',
            ]);

            PaymentEvent::create([
                'payment_id' => $payment->id,
                'actor_id' => $request->user()->id,
                'event' => $approve ? 'MANUAL_PAYMENT_APPROVED' : 'MANUAL_PAYMENT_REJECTED',
                'notes' => $approve ? null : ['reason' => $reason],
            ]);

            return $payment->fresh(['order']);
        });

        if ($approve) {
            $payment = $fulfillment->markPaid($payment, 'MANUAL');
        }

        return response()->json([
            'success' => true,
            'message' => $approve ? 'Payment approved and order fulfilled.' : 'Payment rejected.',
            'data' => $payment,
        ]);
    }

    public function adminReconciliationQueue(Request $request): JsonResponse
    {
        $this->ensureSuperadmin($request);

        $payments = Payment::whereIn('status', ['REFUND_REQUIRED', 'REFUND_PENDING', 'REVIEW'])
            ->where('payment_method', 'MIDTRANS')
            ->with(['order.organization', 'order.user', 'order.invoice', 'events.actor'])
            ->latest('updated_at')
            ->paginate(20);

        return response()->json(['success' => true, 'data' => $payments]);
    }

    public function adminRefund(Request $request, Payment $payment, MidtransService $midtrans): JsonResponse
    {
        $this->ensureSuperadmin($request);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        // Reserve the payment before network I/O; keep the lock duration short.
        DB::transaction(function () use ($request, $payment, $data): void {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            abort_unless($locked->payment_method === 'MIDTRANS', 422, 'Only Midtrans payments can be refunded through the gateway.');
            abort_unless(in_array($locked->status, ['PAID', 'REFUND_REQUIRED', 'REFUND_PENDING'], true), 409, 'Payment is not eligible for refund.');
            abort_unless(data_get($locked->gateway_payload, 'transaction_status') !== 'refund', 409, 'Midtrans already reports refund; wait for bank confirmation instead of retrying');

            $retry = $locked->status === 'REFUND_PENDING';
            $locked->update(['status' => 'REFUND_PENDING']);
            PaymentEvent::create([
                'payment_id' => $locked->id,
                'actor_id' => $request->user()->id,
                'event' => $retry ? 'MIDTRANS_REFUND_REQUEST_RETRIED' : 'MIDTRANS_REFUND_REQUEST_STARTED',
                'notes' => ['reason' => $data['reason']],
            ]);
        });

        // Keep REFUND_PENDING after an ambiguous gateway timeout; the same refund key makes retries idempotent.
        $result = $midtrans->refund($payment->fresh(), $data['reason']);

        PaymentEvent::create([
            'payment_id' => $payment->id,
            'actor_id' => $request->user()->id,
            'event' => 'MIDTRANS_REFUND_REQUESTED',
            'notes' => [
                'reason' => $data['reason'],
                'refund_key' => $result['refund_key'] ?? ('LMS-REFUND-' . $payment->id),
            ],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Midtrans refund request submitted. Final refund status will be updated from the verified webhook.',
            'data' => $result,
        ]);
    }


    public function adminReconcileMidtrans(Request $request, Payment $payment, PaymentFulfillmentService $fulfillment): JsonResponse
    {
        $this->ensureSuperadmin($request);
        $data = $request->validate([
            'outcome' => ['required', 'in:FULL_REFUND_CONFIRMED,PARTIAL_REFUND_RECORDED,PARTIAL_CHARGEBACK_RECORDED,CHARGEBACK_CONFIRMED,EXTERNAL_REFUND_CONFIRMED'],
            'reason' => ['required', 'string', 'max:1000'],
            'reference' => ['required', 'string', 'max:120'],
            'refund_amount' => ['required_if:outcome,PARTIAL_REFUND_RECORDED,PARTIAL_CHARGEBACK_RECORDED', 'nullable', 'numeric', 'gt:0'],
        ]);

        $payment = $fulfillment->reconcileMidtrans(
            $payment,
            $data['outcome'],
            $data['reason'],
            $data['reference'],
            isset($data['refund_amount']) ? (float) $data['refund_amount'] : null
        );

        return response()->json([
            'success' => true,
            'message' => 'Midtrans reconciliation recorded.',
            'data' => $payment,
        ]);
    }

    public function organizationConfirmManualRefund(
        Request $request,
        Payment $payment,
        PaymentFulfillmentService $fulfillment
    ): JsonResponse {
        return $this->confirmManualRefund($request, $payment, 'ORGANIZATION', $fulfillment);
    }

    public function adminConfirmManualRefund(
        Request $request,
        Payment $payment,
        PaymentFulfillmentService $fulfillment
    ): JsonResponse {
        $this->ensureSuperadmin($request);
        return $this->confirmManualRefund($request, $payment, 'PLATFORM', $fulfillment);
    }

    private function confirmManualRefund(
        Request $request,
        Payment $payment,
        string $scope,
        PaymentFulfillmentService $fulfillment
    ): JsonResponse {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'refund_reference' => ['required', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($request, $payment, $scope, $data, $fulfillment): void {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($locked->order_id)->lockForUpdate()->firstOrFail();

            abort_unless($locked->payment_method === 'MANUAL' && $locked->status === 'PAID', 409, 'Only paid manual-transfer payments can be confirmed as refunded.');
            abort_if((int) $order->user_id === (int) $request->user()->id, 403, 'A payer cannot confirm their own refund.');

            if ($scope === 'PLATFORM') {
                abort_unless($order->type === 'ORGANIZATION_SUBSCRIPTION', 403);
            } else {
                $organization = $request->attributes->get('activeOrganization');
                abort_unless(
                    $organization
                        && (int) $organization->id === (int) $order->organization_id
                        && $order->type === 'COURSE_PURCHASE'
                        && $request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']),
                    403
                );
            }

            $fulfillment->markRefunded($locked, 'REFUNDED', [
                'reason' => $data['reason'],
                'refund_reference' => $data['refund_reference'],
                'source' => 'MANUAL',
            ]);
        });

        return response()->json(['success' => true, 'message' => 'Manual refund recorded and access revoked pending any required subscription review.']);
    }


    public function updateBankAccounts(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_unless($request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']), 403);

        $data = $request->validate([
            'bank_accounts' => ['required', 'array', 'min:1', 'max:10'],
            'bank_accounts.*.bank' => ['required', 'string', 'max:80'],
            'bank_accounts.*.account_name' => ['required', 'string', 'max:150'],
            'bank_accounts.*.account_number' => ['required', 'string', 'max:80'],
            'bank_accounts.*.instructions' => ['nullable', 'string', 'max:500'],
            'bank_accounts.*.is_active' => ['sometimes', 'boolean'],
        ]);

        $settings = $organization->settings ?? [];
        data_set($settings, 'billing.bank_accounts', collect($data['bank_accounts'])->map(fn ($account) => [
            ...$account,
            'is_active' => $account['is_active'] ?? true,
        ])->values()->all());
        $organization->update(['settings' => $settings]);

        return response()->json([
            'success' => true,
            'message' => 'Manual payment bank accounts updated.',
            'data' => data_get($organization->fresh()->settings, 'billing.bank_accounts', []),
        ]);
    }

    public function organizationProof(Request $request, Payment $payment): StreamedResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_unless($organization && (int) $payment->order->organization_id === (int) $organization->id, 404);

        $isPayer = (int) $payment->order->user_id === (int) $request->user()->id;
        $isReviewer = $payment->order->type === 'COURSE_PURCHASE'
            && $request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']);
        abort_unless($isPayer || $isReviewer, 403);

        return $this->downloadProof($payment);
    }

    public function adminProof(Request $request, Payment $payment): StreamedResponse
    {
        $this->ensureSuperadmin($request);
        abort_unless($payment->order->type === 'ORGANIZATION_SUBSCRIPTION', 404);
        return $this->downloadProof($payment);
    }

    private function downloadProof(Payment $payment): StreamedResponse
    {
        abort_unless($payment->proof_path, 404);
        return Storage::disk(config('lms.payments.proof_disk', 'local'))
            ->download($payment->proof_path);
    }

    private function ensureSuperadmin(Request $request): void
    {
        abort_unless((bool) $request->user()->is_superadmin, 403, 'Platform SUPERADMIN access is required.');
    }
}
