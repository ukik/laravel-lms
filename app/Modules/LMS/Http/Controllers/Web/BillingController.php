<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Organization;
use App\Models\OrganizationSubscription;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\SubscriptionPlan;
use App\Modules\LMS\Services\MidtransService;
use App\Modules\LMS\Services\PaymentFulfillmentService;
use App\Modules\LMS\Services\SubscriptionService;
use App\Modules\LMS\Services\OrganizationSubscriptionResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingController extends Controller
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
        return view('lms.billing.index', compact('organization', 'subscription', 'plans', 'orders', 'invoices', 'isManager', 'isStudent', 'bankAccounts'));
    }

    public function checkout(Request $request, OrganizationSubscriptionResolver $subscriptions)
    {
        $org = $request->attributes->get('activeOrganization');
        $data = $request->validate(['type' => ['required', 'in:ORGANIZATION_SUBSCRIPTION,COURSE_PURCHASE'],
            'plan_id' => ['required_if:type,ORGANIZATION_SUBSCRIPTION', 'nullable', 'integer'],
            'course_id' => ['required_if:type,COURSE_PURCHASE', 'nullable', 'integer']]);
        if ($data['type'] === 'ORGANIZATION_SUBSCRIPTION') {
            abort_unless($request->user()->hasOrganizationRole($org->id, ['OWNER', 'ADMIN']), 403);
            $item = SubscriptionPlan::where('is_active', true)->where('slug', '!=', 'free')->findOrFail($data['plan_id']);
            abort_if((float) $item->price <= 0 || $item->billing_interval_days < 1, 422, 'Paket berbayar harus memiliki harga dan durasi valid.');
            $itemType = 'SUBSCRIPTION_PLAN'; $name = $item->name; $itemId = $item->id;
            $price = $item->price; $currency = $item->currency;
            $metadata = ['billing_interval_days' => $item->billing_interval_days];
        } else {
            abort_unless($request->user()->hasOrganizationRole($org->id, ['STUDENT']), 403);
            $item = Course::where('organization_id', $org->id)->where('status', 'PUBLISHED')->where('visibility', 'PUBLIC')->findOrFail($data['course_id']);
            abort_if((float) $item->price <= 0, 422);
            abort_if($item->enrollments()->where('user_id', $request->user()->id)->whereIn('status', ['ACTIVE', 'COMPLETED'])->exists(), 409);
            $itemType = 'COURSE'; $name = $item->title; $itemId = $item->id;
            $price = (float) $item->price; $currency = $item->currency; $metadata = ['course_id' => $item->id];
        }
        $order = DB::transaction(function () use ($org, $request, $data, $itemType, $name, $itemId, $price, $currency, $metadata, $subscriptions) {
            Organization::whereKey($org->id)->lockForUpdate()->firstOrFail();
            if ($data['type'] === 'COURSE_PURCHASE') {
                $subscription = $subscriptions->current($org);
                abort_unless($subscription?->hasAccess(), 402, 'Langganan organisasi aktif diperlukan.');
                $course = Course::where('organization_id', $org->id)->lockForUpdate()->findOrFail($itemId);
                abort_if((float) $course->price <= 0, 422);
                abort_if($course->enrollments()->where('user_id', $request->user()->id)->whereIn('status', ['ACTIVE', 'COMPLETED'])->exists(), 409);
                $name = $course->title; $price = $course->price; $currency = $course->currency;
                $metadata = ['course_id' => $course->id];
            } else {
                $item = SubscriptionPlan::where('is_active', true)->lockForUpdate()->findOrFail($itemId);
                $name = $item->name; $price = $item->price; $currency = $item->currency;
                $metadata = ['billing_interval_days' => $item->billing_interval_days];
            }
            $pendingQuery = Order::where('organization_id', $org->id)->where('type', $data['type'])
                ->where('status', 'PENDING')->where('expires_at', '>', now());

            if ($data['type'] === 'ORGANIZATION_SUBSCRIPTION') {
                // A subscription checkout is organization-wide, not user-specific.
                $pendingQuery->whereHas('items', fn ($q) => $q->where('item_type', 'SUBSCRIPTION_PLAN'));
            } else {
                $pendingQuery->where('user_id', $request->user()->id)
                    ->whereHas('items', fn ($q) => $q->where('item_type', $itemType)->where('item_id', $itemId));
            }

            abort_if($pendingQuery->exists(), 409, 'Pesanan yang belum dibayar untuk item ini masih tersedia.');
            $order = Order::create(['order_number' => 'LMS-'.now()->format('Ymd').'-'.Str::upper(Str::random(10)),
                'organization_id' => $org->id, 'user_id' => $request->user()->id, 'type' => $data['type'], 'status' => 'PENDING',
                'currency' => $currency, 'subtotal' => $price, 'discount_total' => 0, 'total' => $price, 'expires_at' => now()->addHours(24)]);
            $order->items()->create(['item_type' => $itemType, 'item_id' => $itemId, 'name' => $name, 'quantity' => 1, 'unit_price' => $price, 'total' => $price, 'metadata' => $metadata]);
            $order->invoice()->create(['invoice_number' => 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(10)), 'status' => 'UNPAID',
                'currency' => $currency, 'subtotal' => $price, 'discount_total' => 0, 'total' => $price, 'issued_at' => now(), 'due_at' => now()->addHours(24)]);
            $order->payments()->create(['status' => 'PENDING', 'currency' => $currency, 'amount' => $price, 'expires_at' => now()->addHours(24)]);
            return $order;
        });
        return redirect()->route('web.billing.index')->with('success', 'Pesanan '.$order->order_number.' berhasil dibuat.');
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
        $accounts = $order->type === 'ORGANIZATION_SUBSCRIPTION' ? config('lms.payments.platform_bank_accounts', []) : data_get($org->settings ?? [], 'billing.bank_accounts', []);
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
        $accounts = $order->type === 'ORGANIZATION_SUBSCRIPTION' ? config('lms.payments.platform_bank_accounts', []) : data_get($org->settings ?? [], 'billing.bank_accounts', []);
        $accounts = collect($accounts)->filter(fn ($account) => is_array($account) && (bool) ($account['is_active'] ?? true))->values();
        return view('lms.billing.manual', compact('payment', 'order', 'accounts'));
    }

    public function submitProof(Request $request, Payment $payment)
    {
        $order = $payment->order()->firstOrFail(); $org = $request->attributes->get('activeOrganization');
        abort_unless($org && (int) $order->organization_id === (int) $org->id && (int) $order->user_id === (int) $request->user()->id, 404);
        abort_unless($payment->payment_method === 'MANUAL' && in_array($payment->status, ['PENDING', 'REJECTED'], true), 409);
        abort_unless($order->isPayable(), 422, 'Pesanan sudah kedaluwarsa.');
        $data = $request->validate(['proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.config('lms.payments.max_proof_kb', 5120)], 'transfer_reference' => ['nullable', 'string', 'max:120']]);
        $disk = config('lms.payments.proof_disk', 'local');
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
        return Storage::disk(config('lms.payments.proof_disk', 'local'))->download($payment->proof_path);
    }

    public function organizationQueue(Request $request)
    {
        $org = $request->attributes->get('activeOrganization');
        abort_unless($request->user()->hasOrganizationRole($org->id, ['OWNER', 'ADMIN']), 403);
        $payments = Payment::where('payment_method', 'MANUAL')->whereIn('status', ['REVIEW', 'APPROVED'])
            ->whereHas('order', fn ($q) => $q->where('organization_id', $org->id)->where('type', 'COURSE_PURCHASE'))
            ->with(['order.user', 'order.invoice', 'events.actor'])->latest('submitted_at')->paginate(20, ['*'], 'review_page');
        $manualRefunds = Payment::where('payment_method', 'MANUAL')->where('status', 'PAID')
            ->whereHas('order', fn ($q) => $q->where('organization_id', $org->id)->where('type', 'COURSE_PURCHASE'))
            ->with(['order.user'])->latest('paid_at')->paginate(20, ['*'], 'refunds_page');
        return view('lms.billing.review', ['payments' => $payments, 'manualRefunds' => $manualRefunds, 'scope' => 'organization']);
    }

    public function platformQueue(Request $request)
    {
        abort_unless((bool) $request->user()->is_superadmin, 403);
        $payments = Payment::where('payment_method', 'MANUAL')->whereIn('status', ['REVIEW', 'APPROVED'])
            ->whereHas('order', fn ($q) => $q->where('type', 'ORGANIZATION_SUBSCRIPTION'))
            ->with(['order.organization', 'order.user', 'order.invoice', 'events.actor'])->latest('submitted_at')->paginate(20);
        return view('lms.billing.review', ['payments' => $payments, 'scope' => 'platform']);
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

        $payments = Payment::whereIn('status', ['REFUND_REQUIRED', 'REFUND_PENDING', 'REVIEW'])
            ->where('payment_method', 'MIDTRANS')
            ->with(['order.organization', 'order.user', 'order.invoice', 'events.actor'])
            ->latest('updated_at')
            ->paginate(20, ['*'], 'payments_page');

        $manualRefunds = Payment::where('payment_method', 'MANUAL')
            ->where('status', 'PAID')
            ->whereHas('order', fn ($query) => $query->where('type', 'ORGANIZATION_SUBSCRIPTION'))
            ->with(['order.organization', 'order.user'])
            ->latest('paid_at')
            ->paginate(20, ['*'], 'manual_refunds_page');

        return view('lms.billing.reconciliation', compact('payments', 'manualRefunds'));
    }

    public function adminRefund(Request $request, Payment $payment, MidtransService $midtrans)
    {
        abort_unless((bool) $request->user()->is_superadmin, 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        // Reserve the payment before contacting Midtrans; never hold a DB lock during network I/O.
        DB::transaction(function () use ($request, $payment, $data): void {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            abort_unless($locked->payment_method === 'MIDTRANS', 422, 'Hanya pembayaran Midtrans yang dapat direfund melalui gateway.');
            abort_unless(in_array($locked->status, ['PAID', 'REFUND_REQUIRED', 'REFUND_PENDING'], true), 409, 'Pembayaran tidak memenuhi syarat refund.');
            abort_unless(data_get($locked->gateway_payload, 'transaction_status') !== 'refund', 409, 'Midtrans sudah melaporkan refund; tunggu konfirmasi bank, jangan kirim ulang.');

            $retry = $locked->status === 'REFUND_PENDING';
            $locked->update(['status' => 'REFUND_PENDING']);
            PaymentEvent::create([
                'payment_id' => $locked->id,
                'actor_id' => $request->user()->id,
                'event' => $retry ? 'MIDTRANS_REFUND_REQUEST_RETRIED' : 'MIDTRANS_REFUND_REQUEST_STARTED',
                'notes' => ['reason' => $data['reason']],
            ]);
        });

        // A timeout can have an ambiguous gateway outcome, so keep REFUND_PENDING for reconciliation.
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

        return back()->with('success', 'Permintaan refund Midtrans dikirim. Status akhir diperbarui melalui webhook terverifikasi.');
    }


    public function reconcileMidtrans(Request $request, Payment $payment, PaymentFulfillmentService $fulfillment)
    {
        abort_unless((bool) $request->user()->is_superadmin, 403);
        $data = $request->validate([
            'outcome' => ['required', 'in:FULL_REFUND_CONFIRMED,PARTIAL_REFUND_RECORDED,PARTIAL_CHARGEBACK_RECORDED,CHARGEBACK_CONFIRMED,EXTERNAL_REFUND_CONFIRMED'],
            'reason' => ['required', 'string', 'max:1000'],
            'reference' => ['required', 'string', 'max:120'],
            'refund_amount' => ['required_if:outcome,PARTIAL_REFUND_RECORDED,PARTIAL_CHARGEBACK_RECORDED', 'nullable', 'numeric', 'gt:0'],
        ]);

        $fulfillment->reconcileMidtrans(
            $payment,
            $data['outcome'],
            $data['reason'],
            $data['reference'],
            isset($data['refund_amount']) ? (float) $data['refund_amount'] : null
        );

        return back()->with('success', 'Hasil rekonsiliasi Midtrans berhasil dicatat.');
    }

    public function confirmManualRefund(Request $request, Payment $payment, PaymentFulfillmentService $fulfillment)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'refund_reference' => ['required', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($request, $payment, $data, $fulfillment): void {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($locked->order_id)->lockForUpdate()->firstOrFail();

            abort_unless($locked->payment_method === 'MANUAL' && $locked->status === 'PAID', 409, 'Hanya pembayaran manual yang sudah dibayar dapat dikonfirmasi refund.');
            abort_if((int) $order->user_id === (int) $request->user()->id, 403, 'Pembayar tidak dapat mengonfirmasi refund sendiri.');

            if ($request->routeIs('web.billing.platform.confirm-refund')) {
                abort_unless((bool) $request->user()->is_superadmin && $order->type === 'ORGANIZATION_SUBSCRIPTION', 403);
            } else {
                $org = $request->attributes->get('activeOrganization');
                abort_unless(
                    $org
                        && (int) $org->id === (int) $order->organization_id
                        && $order->type === 'COURSE_PURCHASE'
                        && $request->user()->hasOrganizationRole($org->id, ['OWNER', 'ADMIN']),
                    403
                );
            }

            $fulfillment->markRefunded($locked, 'REFUNDED', [
                'reason' => $data['reason'],
                'refund_reference' => $data['refund_reference'],
                'source' => 'MANUAL',
            ]);
        });

        return back()->with('success', 'Refund manual dicatat dan akses terkait diperbarui.');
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

        return Storage::disk(config('lms.payments.proof_disk', 'local'))->download($payment->proof_path);
    }
}
