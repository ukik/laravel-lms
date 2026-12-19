<?php

namespace App\Modules\Billing\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Order;
use App\Models\Organization;
use App\Modules\Billing\Models\OrganizationSubscription;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentEvent;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\MidtransService;
use App\Modules\Billing\Services\PaymentFulfillmentService;
use App\Modules\Billing\Services\SubscriptionService;
use App\Modules\Billing\Services\OrganizationSubscriptionResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;


class OrganizationBillingController extends Controller
{
    public function index(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');
        $subscription = app(OrganizationSubscriptionResolver::class)->current($organization);
        $isManager = $request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']);
        $isStudent = $request->user()->hasOrganizationRole($organization->id, ['STUDENT']);
        $plans = $isManager ? SubscriptionPlan::where('is_active', true)->where('slug', '!=', 'free')->orderBy('price')->get() : collect();
        $orders = Order::where('organization_id', $organization->id)->where('user_id', $request->user()->id)
            ->with(['items', 'payments', 'invoice'])->latest('id')->paginate(10, ['*'], 'orders_page');
        $invoices = Invoice::whereHas('order', fn ($q) => $q->where('organization_id', $organization->id)
            ->where('user_id', $request->user()->id))->with('order')->latest('id')->paginate(10, ['*'], 'invoices_page');
        $bankAccounts = data_get($organization->settings ?? [], 'billing.bank_accounts', []);
        $bankAccounts = is_array($bankAccounts) ? $bankAccounts : [];
        return view('billing.organization.index', compact('organization', 'subscription', 'plans', 'orders', 'invoices', 'isManager', 'isStudent', 'bankAccounts'));
    }

    public function initializePayment(Request $request, Order $order, MidtransService $midtrans)
    {
        $org = $request->attributes->get('activeOrganization');
        abort_unless((int) $order->organization_id === (int) $org->id && (int) $order->user_id === (int) $request->user()->id, 404);
        abort_unless($order->type === 'ORGANIZATION_SUBSCRIPTION' ? $request->user()->hasOrganizationRole($org->id, ['OWNER', 'ADMIN']) : $request->user()->hasOrganizationRole($org->id, ['STUDENT']), 403);
        abort_unless($order->isPayable(), 422, 'Pesanan kedaluwarsa atau tidak dapat dibayar.');
        $data = $request->validate(['payment_method' => ['required', 'in:MIDTRANS,MANUAL']]);
        $payment = $order->payments()->latest('id')->firstOrFail();
        abort_unless(in_array($payment->status, ['PENDING', 'REJECTED'], true), 409);
        if ($order->type === 'COURSE_PURCHASE'
            && $data['payment_method'] === 'MIDTRANS'
            && $payment->payment_method !== 'MIDTRANS') {
            throw ValidationException::withMessages(['payment_method' => 'Pembelian kursus saat ini dibayar langsung ke rekening organisasi melalui transfer manual.']);
        }
        if ($payment->payment_method && $payment->payment_method !== $data['payment_method']) abort(409, 'Metode pembayaran sudah dipilih.');
        if ($data['payment_method'] === 'MANUAL' && $order->currency !== 'IDR') throw ValidationException::withMessages(['payment_method' => 'Transfer manual hanya mendukung IDR.']);
        if ($data['payment_method'] === 'MIDTRANS') {
            if ($payment->payment_method === 'MIDTRANS' && data_get($payment->gateway_payload, 'redirect_url')) return redirect()->away(data_get($payment->gateway_payload, 'redirect_url'));
            $transaction = $midtrans->createSnapTransaction($order->load(['user', 'items']));
            $payment->update(['gateway' => 'MIDTRANS', 'payment_method' => 'MIDTRANS', 'gateway_reference' => $order->order_number,
                'status' => 'PENDING', 'proof_path' => null, 'transfer_reference' => null, 'rejection_reason' => null,
                'gateway_payload' => ['snap_token' => $transaction['token'], 'redirect_url' => $transaction['redirect_url']]]);
            PaymentEvent::create(['payment_id' => $payment->id, 'actor_id' => $request->user()->id, 'event' => 'MIDTRANS_TRANSACTION_CREATED']);
            return redirect()->away($transaction['redirect_url']);
        }
        $accounts = $order->type === 'ORGANIZATION_SUBSCRIPTION' ? config('billing.payments.platform_bank_accounts', []) : data_get($org->settings ?? [], 'billing.bank_accounts', []);
        $accounts = collect($accounts)->filter(fn ($a) => is_array($a) && (bool) ($a['is_active'] ?? true))->values();
        if ($accounts->isEmpty()) throw ValidationException::withMessages(['payment_method' => 'Rekening tujuan transfer belum dikonfigurasi.']);
        $payment->update(['gateway' => 'MANUAL', 'payment_method' => 'MANUAL', 'status' => 'PENDING', 'gateway_reference' => null,
            'proof_path' => null, 'transfer_reference' => null, 'submitted_at' => null, 'reviewed_by' => null, 'reviewed_at' => null,
            'rejection_reason' => null, 'gateway_payload' => null]);
        PaymentEvent::create(['payment_id' => $payment->id, 'actor_id' => $request->user()->id, 'event' => 'MANUAL_PAYMENT_SELECTED']);
        return redirect()->route('web.billing.manual', $payment->id);
    }

    public function manualPayment(Request $request, Payment $payment)
    {
        $org = $request->attributes->get('activeOrganization');
        $order = $payment->order()->with('items')->firstOrFail();
        abort_unless((int) $order->organization_id === (int) $org->id && (int) $order->user_id === (int) $request->user()->id, 404);
        abort_unless($payment->payment_method === 'MANUAL' && in_array($payment->status, ['PENDING', 'REJECTED'], true), 404);
        $accounts = $order->type === 'ORGANIZATION_SUBSCRIPTION' ? config('billing.payments.platform_bank_accounts', []) : data_get($org->settings ?? [], 'billing.bank_accounts', []);
        $accounts = collect($accounts)->filter(fn ($account) => is_array($account) && (bool) ($account['is_active'] ?? true))->values();
        return view('billing.organization.manual', compact('payment', 'order', 'accounts'));
    }

    public function submitProof(Request $request, Payment $payment)
    {
        $order = $payment->order()->firstOrFail(); $org = $request->attributes->get('activeOrganization');
        abort_unless($org && (int) $order->organization_id === (int) $org->id && (int) $order->user_id === (int) $request->user()->id, 404);
        abort_unless($payment->payment_method === 'MANUAL' && in_array($payment->status, ['PENDING', 'REJECTED'], true), 409);
        abort_unless($order->isPayable(), 422, 'Pesanan sudah kedaluwarsa.');
        $data = $request->validate(['proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.config('billing.payments.max_proof_kb', 5120)], 'transfer_reference' => ['nullable', 'string', 'max:120']]);
        $disk = config('billing.payments.proof_disk', 'local');
        $path = $data['proof']->store('payment-proofs/'.$order->order_number, $disk);

        if (! $path) {
            throw ValidationException::withMessages(['proof' => 'Bukti pembayaran gagal disimpan. Silakan coba kembali.']);
        }

        try {
            $oldProofPath = DB::transaction(function () use ($request, $payment, $data, $path): ?string {
                $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
                $lockedOrder = Order::whereKey($locked->order_id)->lockForUpdate()->firstOrFail();

                abort_unless($locked->payment_method === 'MANUAL' && in_array($locked->status, ['PENDING', 'REJECTED'], true), 409);
                abort_unless($lockedOrder->isPayable(), 422, 'Pesanan sudah kedaluwarsa.');

                $oldProofPath = $locked->proof_path;
                $locked->update(['proof_path' => $path, 'transfer_reference' => $data['transfer_reference'] ?? null,
                    'submitted_at' => now(), 'status' => 'REVIEW', 'reviewed_by' => null, 'reviewed_at' => null,
                    'rejection_reason' => null]);
                PaymentEvent::create(['payment_id' => $locked->id, 'actor_id' => $request->user()->id,
                    'event' => 'MANUAL_PROOF_SUBMITTED']);

                return $oldProofPath;
            });
        } catch (\Throwable $exception) {
            Storage::disk($disk)->delete($path);
            throw $exception;
        }

        // File lama baru dihapus setelah bukti baru dan audit event berhasil disimpan.
        if ($oldProofPath && $oldProofPath !== $path) {
            Storage::disk($disk)->delete($oldProofPath);
        }
        return redirect()->route('web.billing.index')->with('success', 'Bukti pembayaran dikirim dan menunggu verifikasi.');
    }

    public function proof(Request $request, Payment $payment)
    {
        $org = $request->attributes->get('activeOrganization'); $payment->load('order');
        abort_unless($org && (int) $payment->order->organization_id === (int) $org->id, 404);
        $payer = (int) $payment->order->user_id === (int) $request->user()->id;
        $reviewer = $payment->order->type === 'COURSE_PURCHASE' && $request->user()->hasOrganizationRole($org->id, ['OWNER', 'ADMIN']);
        abort_unless($payer || $reviewer, 403); abort_unless($payment->proof_path, 404);
        return Storage::disk(config('billing.payments.proof_disk', 'local'))->download($payment->proof_path);
    }

    public function organizationQueue(Request $request)
    {
        $org = $request->attributes->get('activeOrganization');
        abort_unless($request->user()->hasOrganizationRole($org->id, ['OWNER', 'ADMIN']), 403);
        $payments = Payment::where('payment_method', 'MANUAL')->whereIn('status', ['REVIEW', 'APPROVED'])
            ->whereHas('order', fn ($q) => $q->where('organization_id', $org->id)->where('type', 'COURSE_PURCHASE'))
            ->with(['order.user', 'order.invoice', 'events.actor'])->latest('submitted_at')->paginate(20, ['*'], 'review_page');
        return view('billing.organization.review', ['payments' => $payments, 'scope' => 'organization']);
    }

    public function platformQueue(Request $request)
    {
        abort_unless((bool) $request->user()->is_superadmin, 403);
        $payments = Payment::where('payment_method', 'MANUAL')->whereIn('status', ['REVIEW', 'APPROVED'])
            ->whereHas('order', fn ($q) => $q->where('type', 'ORGANIZATION_SUBSCRIPTION'))
            ->with(['order.organization', 'order.user', 'order.invoice', 'events.actor'])->latest('submitted_at')->paginate(20);
        return view('billing.organization.review', ['payments' => $payments, 'scope' => 'platform']);
    }

    public function review(Request $request, Payment $payment, PaymentFulfillmentService $fulfillment)
    {
        $data = $request->validate(['decision' => ['required', 'in:APPROVE,REJECT'], 'reason' => ['required_if:decision,REJECT', 'nullable', 'string', 'max:1000']]);
        $org = $request->attributes->get('activeOrganization');
        DB::transaction(function () use ($request, $payment, $data, $org) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($locked->order_id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->payment_method === 'MANUAL' && in_array($locked->status, ['REVIEW', 'APPROVED'], true), 409);
            abort_if($locked->status === 'APPROVED' && $data['decision'] !== 'APPROVE', 409, 'Pembayaran yang sudah disetujui tidak dapat ditolak ulang.');
            abort_if((int) $order->user_id === (int) $request->user()->id, 403);
            $submittedBeforeExpiry = $locked->submitted_at && $order->expires_at && $locked->submitted_at->lte($order->expires_at);
            abort_unless($order->isPayable() || $submittedBeforeExpiry, 422, 'Bukti pembayaran harus dikirim sebelum pesanan kedaluwarsa.');
            if ($request->routeIs('web.billing.platform.review')) {
                abort_unless((bool) $request->user()->is_superadmin && $order->type === 'ORGANIZATION_SUBSCRIPTION', 403);
            } else {
                abort_unless($org && (int) $org->id === (int) $order->organization_id
                    && $order->type === 'COURSE_PURCHASE'
                    && $request->user()->hasOrganizationRole($org->id, ['OWNER', 'ADMIN']), 403);
            }
            $approve = $data['decision'] === 'APPROVE';
            $wasApproved = $locked->status === 'APPROVED';
            $locked->update(['reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'rejection_reason' => $approve ? null : $data['reason'], 'status' => $approve ? 'APPROVED' : 'REJECTED']);
            PaymentEvent::create(['payment_id' => $locked->id, 'actor_id' => $request->user()->id, 'event' => $approve ? ($wasApproved ? 'MANUAL_PAYMENT_FULFILLMENT_RETRIED' : 'MANUAL_PAYMENT_APPROVED') : 'MANUAL_PAYMENT_REJECTED', 'notes' => $approve ? null : ['reason' => $data['reason']]]);
        });
        if ($data['decision'] === 'APPROVE') $fulfillment->markPaid($payment->fresh(), 'MANUAL');
        return back()->with('success', $data['decision'] === 'APPROVE' ? 'Pembayaran disetujui dan pesanan dipenuhi.' : 'Pembayaran ditolak.');
    }

    public function platformReconciliationQueue(Request $request)
    {
        abort_unless((bool) $request->user()->is_superadmin, 403);

        $payments = Payment::where('status', 'REVIEW')
            ->where('payment_method', 'MIDTRANS')
            ->with(['order.organization', 'order.user', 'order.invoice', 'events.actor'])
            ->latest('updated_at')
            ->paginate(20, ['*'], 'payments_page');

        return view('billing.organization.reconciliation', compact('payments'));
    }

    public function reconcileMidtrans(Request $request, Payment $payment, PaymentFulfillmentService $fulfillment)
    {
        abort_unless((bool) $request->user()->is_superadmin, 403);
        $data = $request->validate([
            'outcome' => ['required', 'in:PARTIAL_CHARGEBACK_RECORDED,CHARGEBACK_CONFIRMED'],
            'reason' => ['required', 'string', 'max:1000'],
            'reference' => ['required', 'string', 'max:120'],
            'chargeback_amount' => ['required_if:outcome,PARTIAL_CHARGEBACK_RECORDED', 'nullable', 'numeric', 'gt:0'],
        ]);

        $fulfillment->reconcileMidtrans(
            $payment,
            $data['outcome'],
            $data['reason'],
            $data['reference'],
            isset($data['chargeback_amount']) ? (float) $data['chargeback_amount'] : null
        );

        return back()->with('success', 'Hasil rekonsiliasi Midtrans berhasil dicatat.');
    }

    public function cancelSubscription(Request $request, SubscriptionService $subscriptions)
    {
        $org = $request->attributes->get('activeOrganization');
        abort_unless($request->user()->hasOrganizationRole($org->id, ['OWNER', 'ADMIN']), 403);
        $subscription = OrganizationSubscription::where('organization_id', $org->id)->where('status', 'ACTIVE')->latest('id')->firstOrFail();
        $subscriptions->cancelAtPeriodEnd($subscription);
        return back()->with('success', 'Pembatalan langganan dijadwalkan pada akhir periode.');
    }

    public function updateBankAccounts(Request $request)
    {
        $org = $request->attributes->get('activeOrganization');
        abort_unless($request->user()->hasOrganizationRole($org->id, ['OWNER', 'ADMIN']), 403);
        $data = $request->validate(['bank_accounts' => ['required', 'array', 'min:1', 'max:10'], 'bank_accounts.*.bank' => ['required', 'string', 'max:80'],
            'bank_accounts.*.account_name' => ['required', 'string', 'max:150'], 'bank_accounts.*.account_number' => ['required', 'string', 'max:80'],
            'bank_accounts.*.instructions' => ['nullable', 'string', 'max:500'], 'bank_accounts.*.is_active' => ['sometimes', 'boolean']]);
        $settings = $org->settings ?? [];
        data_set($settings, 'billing.bank_accounts', collect($data['bank_accounts'])->map(fn ($a) => [...$a, 'is_active' => $a['is_active'] ?? true])->values()->all());
        $org->update(['settings' => $settings]);
        return back()->with('success', 'Rekening transfer organisasi diperbarui.');
    }

    public function platformProof(Request $request, Payment $payment)
    {
        abort_unless((bool) $request->user()->is_superadmin, 403);
        abort_unless($payment->order()->where('type', 'ORGANIZATION_SUBSCRIPTION')->exists(), 404);
        abort_unless($payment->proof_path, 404);

        return Storage::disk(config('billing.payments.proof_disk', 'local'))->download($payment->proof_path);
    }
}
