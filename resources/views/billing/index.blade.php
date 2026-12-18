@extends('layouts.app')
@section('title', 'Tagihan')
@section('content')
<h4 class="page-title">Tagihan & Langganan</h4><p class="grey-text">{{ $organization->name }}</p>
<div class="card"><div class="card-content"><span class="card-title">Langganan Saat Ini</span>
@if($subscription)<div class="row"><div class="col s12 m4"><span class="grey-text">Paket</span><h6>{{ $subscription->plan?->name ?? '-' }}</h6></div><div class="col s12 m4"><span class="grey-text">Status</span><h6>{{ $subscription->effective_status }}</h6></div><div class="col s12 m4"><span class="grey-text">Berakhir</span><h6>{{ $subscription->ends_at?->format('d M Y H:i') ?? '-' }}</h6></div></div>@else<p class="grey-text">Belum ada langganan aktif.</p>@endif
</div></div>
<h5>Paket Tersedia</h5><div class="row">@forelse($plans as $plan)<div class="col s12 m6 l4"><div class="card"><div class="card-content"><span class="card-title">{{ $plan->name }}</span><h5>{{ $plan->currency }} {{ number_format((float) $plan->price, 0, ',', '.') }}</h5><p class="grey-text">{{ $plan->billing_interval_days }} hari</p><p class="text-small">Pembelian dan pembayaran paket tersedia melalui API LMS pada tahap ini.</p></div></div></div>@empty<p class="grey-text">Belum ada paket aktif.</p>@endforelse</div>
<div class="row">
<div class="col s12 l6"><div class="card"><div class="card-content"><span class="card-title">Pesanan</span>@forelse($orders as $order)<div class="divider"></div><p><strong>{{ $order->order_number }}</strong><span class="right">{{ $order->effective_status }}</span><br>{{ $order->currency }} {{ number_format((float) $order->total, 2) }}</p>@empty<p class="grey-text">Belum ada pesanan.</p>@endforelse</div><div class="card-action">{{ $orders->links('vendor.pagination.materialize') }}</div></div></div>
<div class="col s12 l6"><div class="card"><div class="card-content"><span class="card-title">Invoice</span>@forelse($invoices as $invoice)<div class="divider"></div><p><strong>{{ $invoice->invoice_number }}</strong><span class="right">{{ $invoice->effective_status }}</span><br>{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</p>@empty<p class="grey-text">Belum ada invoice.</p>@endforelse</div><div class="card-action">{{ $invoices->links('vendor.pagination.materialize') }}</div></div></div>
</div>
@endsection