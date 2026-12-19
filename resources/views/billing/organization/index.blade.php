@extends('layouts.app')
@section('title', 'Tagihan')
@section('content')
<h4 class="page-title">Tagihan & Langganan</h4><p class="grey-text">{{ $organization->name }}</p>
@php($bankAccounts = old('bank_accounts', $bankAccounts))
@php($bankAccounts = is_array($bankAccounts) ? array_filter($bankAccounts, 'is_array') : [])
<div class="card"><div class="card-content"><span class="card-title">Langganan Saat Ini</span>
@if($subscription)
<div class="row"><div class="col s12 m3"><span class="grey-text">Paket</span><h6>{{ $subscription->plan?->name ?? '-' }}</h6></div><div class="col s12 m3"><span class="grey-text">Status</span><h6>{{ $subscription->effective_status }}</h6></div><div class="col s12 m3"><span class="grey-text">Mulai</span><h6>{{ $subscription->starts_at?->format('d M Y') ?? '-' }}</h6></div><div class="col s12 m3"><span class="grey-text">Berakhir</span><h6>{{ $subscription->effectiveEndsAt()?->format('d M Y H:i') ?? '-' }}</h6></div></div>
@if($subscription->scheduledPlan && $subscription->change_effective_at)<div class="card-panel blue lighten-5"><strong>Perubahan paket terjadwal:</strong> {{ $subscription->scheduledPlan->name }} mulai {{ $subscription->change_effective_at->format('d M Y H:i') }}</div>@endif
@if($isManager && $subscription->status === 'ACTIVE' && !$subscription->plan?->is_permanent)
<form method="POST" action="{{ route('web.billing.subscription.cancel') }}" onsubmit="return confirm('Batalkan perpanjangan langganan pada akhir periode?')">@csrf<button class="btn-flat red-text">Batalkan perpanjangan</button></form>
@endif
@else<p class="grey-text">Belum ada langganan aktif.</p>@endif
</div></div>
@if($isManager)
<h5>Paket Langganan</h5><div class="row">
@forelse($plans as $plan)
<div class="col s12 m6 l4"><div class="card"><div class="card-content"><span class="card-title">{{ $plan->name }}</span><h5>{{ $plan->currency }} {{ number_format((float)$plan->price, 0, ',', '.') }}</h5><p class="grey-text">{{ $plan->billing_interval_days }} hari</p><p>{{ $plan->description }}</p>@if(is_array($plan->features) && count($plan->features))<div class="divider" style="margin:12px 0"></div><strong>Fitur paket</strong><ul class="browser-default">@foreach($plan->features as $feature => $enabled)@if(is_int($feature))<li>{{ str_replace('_', ' ', $enabled) }}</li>@elseif($enabled)<li>{{ str_replace('_', ' ', $feature) }}</li>@endif @endforeach</ul>@endif<p class="grey-text">Maks. anggota: {{ data_get($plan->limits ?? [], 'max_members', $plan->max_members) ?? 'Tidak dibatasi' }} · Maks. kursus: {{ data_get($plan->limits ?? [], 'max_courses', $plan->max_courses) ?? 'Tidak dibatasi' }}</p></div>
<div class="card-action"><form method="POST" action="{{ route('web.billing.checkout') }}">@csrf<input type="hidden" name="type" value="ORGANIZATION_SUBSCRIPTION"><input type="hidden" name="plan_id" value="{{ $plan->id }}"><button class="btn">Pilih Paket</button></form></div></div></div>
@empty<p class="grey-text">Belum ada paket aktif.</p>@endforelse
</div>
@endif
@if($isManager)
<div class="card"><div class="card-content"><span class="card-title">Rekening Transfer Organisasi</span><p class="grey-text">Rekening ini digunakan untuk pembayaran manual pembelian kursus dalam organisasi. Pembayaran langganan organisasi menggunakan rekening platform.</p>
<form method="POST" action="{{ route('web.billing.bank-accounts.update') }}">@csrf @method('PUT')
<div id="bank-account-fields">
@if(count($bankAccounts))
@foreach($bankAccounts as $i => $account)
<div class="row bank-account-row" data-index="{{ $i }}">
<div class="input-field col s12 m3"><input name="bank_accounts[{{ $i }}][bank]" value="{{ $account['bank'] ?? '' }}" required maxlength="80"><label class="active">Nama Bank</label></div>
<div class="input-field col s12 m3"><input name="bank_accounts[{{ $i }}][account_name]" value="{{ $account['account_name'] ?? '' }}" required maxlength="150"><label class="active">Nama Pemilik Rekening</label></div>
<div class="input-field col s12 m3"><input name="bank_accounts[{{ $i }}][account_number]" value="{{ $account['account_number'] ?? '' }}" required maxlength="80"><label class="active">Nomor Rekening</label></div>
<div class="input-field col s12 m3"><input name="bank_accounts[{{ $i }}][instructions]" value="{{ $account['instructions'] ?? '' }}" maxlength="500"><label class="active">Instruksi (opsional)</label></div>
<div class="col s12"><input type="hidden" name="bank_accounts[{{ $i }}][is_active]" value="0"><label><input type="checkbox" name="bank_accounts[{{ $i }}][is_active]" value="1" {{ ($account['is_active'] ?? true) ? 'checked' : '' }}><span>Aktif</span></label> <button type="button" class="btn-flat red-text remove-bank-account">Hapus rekening</button></div>
</div>
@endforeach
@else
<div class="row bank-account-row" data-index="0">
<div class="input-field col s12 m3"><input name="bank_accounts[0][bank]" required maxlength="80"><label>Nama Bank</label></div>
<div class="input-field col s12 m3"><input name="bank_accounts[0][account_name]" required maxlength="150"><label>Nama Pemilik Rekening</label></div>
<div class="input-field col s12 m3"><input name="bank_accounts[0][account_number]" required maxlength="80"><label>Nomor Rekening</label></div>
<div class="input-field col s12 m3"><input name="bank_accounts[0][instructions]" maxlength="500"><label>Instruksi (opsional)</label></div>
<div class="col s12"><input type="hidden" name="bank_accounts[0][is_active]" value="0"><label><input type="checkbox" name="bank_accounts[0][is_active]" value="1" checked><span>Aktif</span></label> <button type="button" class="btn-flat red-text remove-bank-account">Hapus rekening</button></div>
</div>
@endif
</div>
<div class="row"><div class="col s12"><button type="button" id="add-bank-account" class="btn-flat blue-text"><i class="material-icons left">add</i>Tambah Rekening</button> <button class="btn">Simpan Rekening</button></div></div>
</form>
@push('scripts')
<script>
$(function () {
    const $list = $('#bank-account-fields');
    let nextIndex = Math.max(-1, ...$list.children('.bank-account-row').map(function () {
        return Number($(this).data('index'));
    }).get()) + 1;

    const syncButtons = function () {
        const count = $list.children('.bank-account-row').length;
        $('.remove-bank-account').prop('disabled', count <= 1);
        $('#add-bank-account').prop('disabled', count >= 10);
    };

    $('#add-bank-account').on('click', function () {
        if ($list.children('.bank-account-row').length >= 10) return;
        const i = nextIndex++;
        $list.append(`<div class="row bank-account-row" data-index="${i}">
            <div class="input-field col s12 m3"><input name="bank_accounts[${i}][bank]" required maxlength="80"><label class="active">Nama Bank</label></div>
            <div class="input-field col s12 m3"><input name="bank_accounts[${i}][account_name]" required maxlength="150"><label class="active">Nama Pemilik Rekening</label></div>
            <div class="input-field col s12 m3"><input name="bank_accounts[${i}][account_number]" required maxlength="80"><label class="active">Nomor Rekening</label></div>
            <div class="input-field col s12 m3"><input name="bank_accounts[${i}][instructions]" maxlength="500"><label class="active">Instruksi (opsional)</label></div>
            <div class="col s12"><input type="hidden" name="bank_accounts[${i}][is_active]" value="0"><label><input type="checkbox" name="bank_accounts[${i}][is_active]" value="1" checked><span>Aktif</span></label> <button type="button" class="btn-flat red-text remove-bank-account">Hapus rekening</button></div>
        </div>`);
        syncButtons();
    });

    $(document).on('click', '.remove-bank-account', function () {
        if ($list.children('.bank-account-row').length > 1) {
            $(this).closest('.bank-account-row').remove();
            syncButtons();
        }
    });

    syncButtons();
});
</script>
@endpush
@if(!empty($bankAccounts))<h6>Rekening tersimpan</h6><ul class="browser-default">@foreach($bankAccounts as $account)<li>{{ $account['bank'] ?? '-' }} — {{ $account['account_name'] ?? '-' }} ({{ $account['account_number'] ?? '-' }}) {{ ($account['is_active'] ?? true) ? 'Aktif' : 'Nonaktif' }}</li>@endforeach</ul>@endif
</div></div>
<a href="{{ route('web.billing.organization.queue') }}" class="btn-flat">Verifikasi pembayaran kursus</a>
@endif
@if($isStudent)<p><a href="{{ route('web.student-learning.catalog') }}">Lihat katalog kursus</a> untuk membeli kursus berbayar.</p>@endif
<div class="row">
<div class="col s12 l6"><div class="card"><div class="card-content"><span class="card-title">Pesanan</span>
@forelse($orders as $order)
<div class="divider"></div><p><strong>{{ $order->order_number }}</strong><span class="right">{{ $order->effective_status }}</span><br>{{ $order->currency }} {{ number_format((float)$order->total, 0, ',', '.') }}<br><small>{{ $order->type }} · Berakhir {{ $order->expires_at?->format('d M Y H:i') }}</small></p>
<ul class="browser-default">@foreach($order->items as $item)<li>{{ $item->name }} × {{ $item->quantity }} — {{ $order->currency }} {{ number_format((float) $item->total, 0, ',', '.') }}</li>@endforeach</ul>
@if($order->invoice)<small class="grey-text">Invoice: {{ $order->invoice->invoice_number }} · {{ $order->invoice->effective_status }}</small>@endif
@if($order->payments->isNotEmpty())
@php($payment = $order->payments->sortByDesc('id')->first())
<p><small class="grey-text">Metode: {{ $payment->payment_method ?? 'Belum dipilih' }} · Status pembayaran: {{ $payment->status }}</small></p>
@if($payment->status === 'REJECTED')<p class="red-text">Bukti pembayaran ditolak: {{ $payment->rejection_reason }}</p>@endif
@if(in_array($payment->status, ['PENDING','REJECTED']))
    @if($order->status === 'PENDING' && $order->expires_at?->isFuture())
        <form method="POST" action="{{ route('web.billing.payment.initialize', $order->id) }}" class="inline-form">@csrf
        @if($order->type === 'ORGANIZATION_SUBSCRIPTION' && (!$payment->payment_method || $payment->payment_method === 'MIDTRANS'))<button name="payment_method" value="MIDTRANS" class="btn-small">Bayar Midtrans</button>@endif
        @if(($order->type === 'COURSE_PURCHASE' && $payment->payment_method === 'MIDTRANS') || !$payment->payment_method || $payment->payment_method === 'MANUAL')<button name="payment_method" value="MANUAL" class="btn-small grey darken-1">Transfer Manual</button>@endif
        @if($order->type === 'COURSE_PURCHASE' && $payment->payment_method === 'MIDTRANS')<button name="payment_method" value="MIDTRANS" class="btn-small">Lanjutkan pembayaran sebelumnya</button>@endif
        </form>
        @if($payment->payment_method === 'MANUAL')<a href="{{ route('web.billing.manual', $payment->id) }}">Lihat instruksi / kirim bukti</a>@endif
    @else
        <p class="red-text">Pesanan sudah kedaluwarsa dan tidak dapat dibayar.</p>
    @endif
@elseif($payment->status === 'REVIEW')
    <p class="orange-text">Bukti transfer sedang diverifikasi.</p>
@elseif($payment->status === 'APPROVED')
    <p class="orange-text">Pembayaran disetujui. Sistem sedang menyelesaikan aktivasi akses; admin dapat mencoba ulang jika diperlukan.</p>
@elseif($payment->status === 'PAID')
    <p class="green-text">Pembayaran berhasil.</p>
@elseif($payment->status === 'REFUND_PENDING')
    <p class="orange-text">Permintaan refund sedang diproses.</p>
@elseif($payment->status === 'REFUNDED')
    <p class="grey-text">Pembayaran telah dikembalikan.</p>
@endif
@endif
@empty<p class="grey-text">Belum ada pesanan.</p>@endforelse
</div><div class="card-action">{{ $orders->links('vendor.pagination.materialize') }}</div></div></div>
<div class="col s12 l6"><div class="card"><div class="card-content"><span class="card-title">Invoice</span>
@forelse($invoices as $invoice)<div class="divider"></div><p><strong>{{ $invoice->invoice_number }}</strong><span class="right">{{ $invoice->effective_status }}</span><br>{{ $invoice->currency }} {{ number_format((float)$invoice->total, 0, ',', '.') }}<br><small>Jatuh tempo {{ $invoice->due_at?->format('d M Y H:i') }}</small></p>
@empty<p class="grey-text">Belum ada invoice.</p>@endforelse
</div><div class="card-action">{{ $invoices->links('vendor.pagination.materialize') }}</div></div></div>
</div>
@endsection
