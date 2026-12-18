@extends('layouts.app')
@section('title', 'Tagihan')
@section('content')
<h4 class="page-title">Tagihan & Langganan</h4><p class="grey-text">{{ $organization->name }}</p>
<div class="card"><div class="card-content"><span class="card-title">Langganan Saat Ini</span>
@if($subscription)
<div class="row"><div class="col s12 m4"><span class="grey-text">Paket</span><h6>{{ $subscription->plan?->name ?? '-' }}</h6></div><div class="col s12 m4"><span class="grey-text">Status</span><h6>{{ $subscription->effective_status }}</h6></div><div class="col s12 m4"><span class="grey-text">Berakhir</span><h6>{{ $subscription->ends_at?->format('d M Y H:i') ?? '-' }}</h6></div></div>
@if($isManager && $subscription->status === 'ACTIVE')
<form method="POST" action="{{ route('web.billing.subscription.cancel') }}" onsubmit="return confirm('Batalkan perpanjangan langganan pada akhir periode?')">@csrf<button class="btn-flat red-text">Batalkan perpanjangan</button></form>
@endif
@else<p class="grey-text">Belum ada langganan aktif.</p>@endif
</div></div>
@if($isManager)
<h5>Paket Langganan</h5><div class="row">
@forelse($plans as $plan)
<div class="col s12 m6 l4"><div class="card"><div class="card-content"><span class="card-title">{{ $plan->name }}</span><h5>{{ $plan->currency }} {{ number_format((float)$plan->price, 0, ',', '.') }}</h5><p class="grey-text">{{ $plan->billing_interval_days }} hari</p><p>{{ $plan->description }}</p></div>
<div class="card-action"><form method="POST" action="{{ route('web.billing.checkout') }}">@csrf<input type="hidden" name="type" value="ORGANIZATION_SUBSCRIPTION"><input type="hidden" name="plan_id" value="{{ $plan->id }}"><button class="btn">Pilih Paket</button></form></div></div></div>
@empty<p class="grey-text">Belum ada paket aktif.</p>@endforelse
</div>
@endif
@if($isManager)
<div class="card"><div class="card-content"><span class="card-title">Rekening Transfer Organisasi</span><p class="grey-text">Rekening ini digunakan untuk pembayaran manual pembelian kursus dalam organisasi. Pembayaran langganan organisasi menggunakan rekening platform.</p>
<form method="POST" action="{{ route('web.billing.bank-accounts.update') }}">@csrf @method('PUT')
<div class="row"><div class="input-field col s12 m3"><input name="bank_accounts[0][bank]" required><label>Nama Bank</label></div><div class="input-field col s12 m3"><input name="bank_accounts[0][account_name]" required><label>Nama Pemilik Rekening</label></div><div class="input-field col s12 m3"><input name="bank_accounts[0][account_number]" required><label>Nomor Rekening</label></div><div class="input-field col s12 m3"><input name="bank_accounts[0][instructions]"><label>Instruksi (opsional)</label></div></div>
<label><input type="checkbox" name="bank_accounts[0][is_active]" value="1" checked><span>Aktif</span></label><p><button class="btn">Simpan Rekening</button></p>
</form>
@if(!empty($bankAccounts))<h6>Rekening tersimpan</h6><ul class="browser-default">@foreach($bankAccounts as $account)<li>{{ $account['bank'] ?? '-' }} — {{ $account['account_name'] ?? '-' }} ({{ $account['account_number'] ?? '-' }}) {{ ($account['is_active'] ?? true) ? 'Aktif' : 'Nonaktif' }}</li>@endforeach</ul>@endif
</div></div>
<a href="{{ route('web.billing.organization.queue') }}" class="btn-flat">Verifikasi pembayaran kursus</a>
@endif
@if($isStudent)<p><a href="{{ route('web.student-learning.catalog') }}">Lihat katalog kursus</a> untuk membeli kursus berbayar.</p>@endif
<div class="row">
<div class="col s12 l6"><div class="card"><div class="card-content"><span class="card-title">Pesanan</span>
@forelse($orders as $order)
<div class="divider"></div><p><strong>{{ $order->order_number }}</strong><span class="right">{{ $order->effective_status }}</span><br>{{ $order->currency }} {{ number_format((float)$order->total, 0, ',', '.') }}<br><small>{{ $order->type }} · Berakhir {{ $order->expires_at?->format('d M Y H:i') }}</small></p>
@if($order->status === 'PENDING' && $order->expires_at?->isFuture() && $order->payments->isNotEmpty())
@php($payment = $order->payments->sortByDesc('id')->first())
@if(in_array($payment->status, ['PENDING','REJECTED']))
<form method="POST" action="{{ route('web.billing.payment.initialize', $order->id) }}" class="inline-form">@csrf
<button name="payment_method" value="MIDTRANS" class="btn-small">Bayar Midtrans</button>
<button name="payment_method" value="MANUAL" class="btn-small grey darken-1">Transfer Manual</button>
</form>
@if($payment->payment_method === 'MANUAL')<a href="{{ route('web.billing.manual', $payment->id) }}">Lihat instruksi / kirim bukti</a>@endif
@elseif($payment->status === 'REVIEW')
<p class="orange-text">Bukti transfer sedang diverifikasi.</p>
@elseif($payment->status === 'PAID')
<p class="green-text">Pembayaran berhasil.</p>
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
