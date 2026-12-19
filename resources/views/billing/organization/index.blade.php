@extends('layouts.app')
@section('title', 'Tagihan')
@section('content')
<h4 class="page-title">Tagihan & Langganan</h4>
<p class="grey-text">{{ $organization->name }}</p>

<div class="card">
    <div class="card-content">
        <span class="card-title">Langganan Saat Ini</span>
        @if($subscription)
            <div class="row">
                <div class="col s12 m3"><span class="grey-text">Paket</span><h6>{{ $subscription->plan?->name ?? '-' }}</h6></div>
                <div class="col s12 m3"><span class="grey-text">Status</span><h6>{{ $subscription->effective_status }}</h6></div>
                <div class="col s12 m3"><span class="grey-text">Mulai</span><h6>{{ $subscription->starts_at?->format('d M Y') ?? '-' }}</h6></div>
                <div class="col s12 m3"><span class="grey-text">Berakhir</span><h6>{{ $subscription->effectiveEndsAt()?->format('d M Y H:i') ?? '-' }}</h6></div>
            </div>
            @if($subscription->scheduledPlan && $subscription->change_effective_at)
                <div class="card-panel blue lighten-5"><strong>Perubahan paket terjadwal:</strong> {{ $subscription->scheduledPlan->name }} mulai {{ $subscription->change_effective_at->format('d M Y H:i') }}</div>
            @endif
            @if($isManager && $subscription->status === 'ACTIVE' && !$subscription->plan?->is_permanent)
                <form method="POST" action="{{ route('web.billing.subscription.cancel') }}" onsubmit="return confirm('Batalkan perpanjangan langganan pada akhir periode?')">
                    @csrf
                    <button class="btn-flat red-text">Batalkan perpanjangan</button>
                </form>
            @endif
        @else
            <p class="grey-text">Belum ada langganan aktif.</p>
        @endif
    </div>
</div>

@if($isManager)
    <h5>Paket Langganan</h5>
    <div class="row">
        @forelse($plans as $plan)
            <div class="col s12 m6 l4">
                <div class="card">
                    <div class="card-content">
                        <span class="card-title">{{ $plan->name }}</span>
                        <h5>{{ $plan->currency }} {{ number_format((float) $plan->price, 0, ',', '.') }}</h5>
                        <p class="grey-text">{{ $plan->billing_interval_days }} hari</p>
                        <p>{{ $plan->description }}</p>
                        @if(is_array($plan->features) && count($plan->features))
                            <div class="divider" style="margin:12px 0"></div>
                            <strong>Fitur paket</strong>
                            <ul class="browser-default">
                                @foreach($plan->features as $feature => $enabled)
                                    @if(is_int($feature))
                                        <li>{{ str_replace('_', ' ', $enabled) }}</li>
                                    @elseif($enabled)
                                        <li>{{ str_replace('_', ' ', $feature) }}</li>
                                    @endif
                                @endforeach
                            </ul>
                        @endif
                        <p class="grey-text">Maks. anggota: {{ data_get($plan->limits ?? [], 'max_members', $plan->max_members) ?? 'Tidak dibatasi' }} · Maks. kursus: {{ data_get($plan->limits ?? [], 'max_courses', $plan->max_courses) ?? 'Tidak dibatasi' }}</p>
                    </div>
                    <div class="card-action">
                        <form method="POST" action="{{ route('web.billing.checkout') }}">
                            @csrf
                            <input type="hidden" name="type" value="ORGANIZATION_SUBSCRIPTION">
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <button class="btn">Pilih Paket</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <p class="grey-text">Belum ada paket aktif.</p>
        @endforelse
    </div>
@endif

<div class="row">
    <div class="col s12 l6">
        <div class="card">
            <div class="card-content">
                <span class="card-title">Riwayat Pesanan Langganan</span>
                @forelse($orders as $order)
                    <div class="divider"></div>
                    <p>
                        <strong>{{ $order->order_number }}</strong>
                        <span class="right">{{ $order->effective_status }}</span><br>
                        {{ $order->currency }} {{ number_format((float) $order->total, 0, ',', '.') }}<br>
                        <small>Langganan · Berakhir {{ $order->expires_at?->format('d M Y H:i') }}</small>
                    </p>
                    <ul class="browser-default">
                        @foreach($order->items as $item)
                            <li>{{ $item->name }} × {{ $item->quantity }} — {{ $order->currency }} {{ number_format((float) $item->total, 0, ',', '.') }}</li>
                        @endforeach
                    </ul>
                    @if($order->invoice)
                        <small class="grey-text">Invoice: {{ $order->invoice->invoice_number }} · {{ $order->invoice->effective_status }}</small>
                    @endif
                    @if($order->payments->isNotEmpty())
                        @php($payment = $order->payments->sortByDesc('id')->first())
                        <p><small class="grey-text">Metode: {{ $payment->payment_method ?? 'Belum dipilih' }} · Status pembayaran: {{ $payment->status }}</small></p>
                        @if($payment->status === 'REJECTED')
                            <p class="red-text">Bukti pembayaran ditolak: {{ $payment->rejection_reason }}</p>
                        @endif
                        @if(in_array($payment->status, ['PENDING', 'REJECTED']))
                            @if($order->status === 'PENDING' && $order->expires_at?->isFuture())
                                <form method="POST" action="{{ route('web.billing.payment.initialize', $order->id) }}" class="inline-form">
                                    @csrf
                                    @if(!$payment->payment_method || $payment->payment_method === 'MIDTRANS')
                                        <button name="payment_method" value="MIDTRANS" class="btn-small">Bayar Midtrans</button>
                                    @endif
                                    @if(!$payment->payment_method || $payment->payment_method === 'MANUAL')
                                        <button name="payment_method" value="MANUAL" class="btn-small grey darken-1">Transfer Manual</button>
                                    @endif
                                </form>
                                @if($payment->payment_method === 'MANUAL')
                                    <a href="{{ route('web.billing.manual', $payment->id) }}">Lihat instruksi / kirim bukti</a>
                                @endif
                            @else
                                <p class="red-text">Pesanan sudah kedaluwarsa dan tidak dapat dibayar.</p>
                            @endif
                        @elseif($payment->status === 'REVIEW')
                            <p class="orange-text">Bukti transfer sedang diverifikasi platform.</p>
                        @elseif($payment->status === 'APPROVED')
                            <p class="orange-text">Pembayaran disetujui. Sistem sedang menyelesaikan aktivasi langganan.</p>
                        @elseif($payment->status === 'PAID')
                            <p class="green-text">Pembayaran berhasil.</p>
                        @elseif(in_array($payment->status, ['CANCELLED', 'CHARGEBACK', 'REFUNDED']))
                            <p class="grey-text">Status transaksi: {{ $payment->status }}.</p>
                        @endif
                    @endif
                @empty
                    <p class="grey-text">Belum ada pesanan langganan.</p>
                @endforelse
            </div>
            <div class="card-action">{{ $orders->links('vendor.pagination.materialize') }}</div>
        </div>
    </div>
    <div class="col s12 l6">
        <div class="card">
            <div class="card-content">
                <span class="card-title">Invoice Langganan</span>
                @forelse($invoices as $invoice)
                    <div class="divider"></div>
                    <p>
                        <strong>{{ $invoice->invoice_number }}</strong>
                        <span class="right">{{ $invoice->effective_status }}</span><br>
                        {{ $invoice->currency }} {{ number_format((float) $invoice->total, 0, ',', '.') }}<br>
                        <small>Jatuh tempo {{ $invoice->due_at?->format('d M Y H:i') }}</small>
                    </p>
                @empty
                    <p class="grey-text">Belum ada invoice langganan.</p>
                @endforelse
            </div>
            <div class="card-action">{{ $invoices->links('vendor.pagination.materialize') }}</div>
        </div>
    </div>
</div>
@endsection
