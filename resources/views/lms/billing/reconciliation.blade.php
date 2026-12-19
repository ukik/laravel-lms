@extends('layouts.app')
@section('title', 'Rekonsiliasi Pembayaran')
@section('content')
@php($oldGatewayRefund = old('_gateway_payment'))
@php($oldPlatformManualRefund = old('_manual_payment'))
<h4 class="page-title">Rekonsiliasi & Refund Pembayaran</h4>
<p class="grey-text">Tinjau pembayaran Midtrans yang memerlukan tindak lanjut dan catat pengembalian dana transfer manual.</p>

<div class="card">
    <div class="card-content">
        <span class="card-title">Pembayaran Midtrans</span>
        <table class="striped responsive-table">
            <thead><tr><th>Pesanan</th><th>Organisasi</th><th>Pembayar</th><th>Jumlah</th><th>Status</th><th>Tindakan</th></tr></thead>
            <tbody>
            @forelse($payments as $payment)
                <tr>
                    <td>{{ $payment->order->order_number }}<br><small>{{ $payment->updated_at?->format('d M Y H:i') }}</small></td>
                    <td>{{ $payment->order->organization->name }}</td>
                    <td>{{ $payment->order->user->name }}<br><small>{{ $payment->order->user->email }}</small></td>
                    <td>{{ $payment->currency }} {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                    <td>{{ $payment->effective_status }}</td>
                    <td>
                        @if(in_array($payment->status, ['PAID', 'REFUND_REQUIRED', 'REFUND_PENDING'], true))
                            <form method="POST" action="{{ route('web.billing.platform.refund', $payment->id) }}" onsubmit="return confirm('Ajukan refund melalui Midtrans?')">
                                @csrf<input type="hidden" name="_gateway_payment" value="{{ $payment->id }}">
                                <div class="input-field"><input name="reason" id="refund-reason-{{ $payment->id }}" value="{{ $oldGatewayRefund == $payment->id ? old('reason') : '' }}" maxlength="255" required><label for="refund-reason-{{ $payment->id }}">Alasan refund</label></div>
                                <button class="btn-small red">{{ $payment->status === 'REFUND_PENDING' ? 'Coba Ulang Refund' : 'Ajukan Refund' }}</button>
                            </form>
                        @else
                            <span class="grey-text">Menunggu pembaruan status gateway.</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Tidak ada pembayaran Midtrans yang perlu ditindaklanjuti.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $payments->links('vendor.pagination.materialize') }}
    </div>
</div>

<div class="card">
    <div class="card-content">
        <span class="card-title">Konfirmasi Refund Manual — Langganan Organisasi</span>
        <p class="grey-text">Gunakan setelah dana benar-benar dikembalikan di luar sistem pembayaran.</p>
        <table class="striped responsive-table">
            <thead><tr><th>Pesanan</th><th>Organisasi</th><th>Pembayar</th><th>Jumlah</th><th>Tanggal Bayar</th><th>Konfirmasi</th></tr></thead>
            <tbody>
            @forelse($manualRefunds as $payment)
                <tr>
                    <td>{{ $payment->order->order_number }}</td>
                    <td>{{ $payment->order->organization->name }}</td>
                    <td>{{ $payment->order->user->name }}</td>
                    <td>{{ $payment->currency }} {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                    <td>{{ $payment->paid_at?->format('d M Y H:i') ?? '-' }}</td>
                    <td>
                        <form method="POST" action="{{ route('web.billing.platform.confirm-refund', $payment->id) }}">
                            @csrf<input type="hidden" name="_manual_payment" value="{{ $payment->id }}">
                            <div class="input-field"><input name="reason" id="manual-reason-{{ $payment->id }}" value="{{ $oldPlatformManualRefund == $payment->id ? old('reason') : '' }}" maxlength="1000" required><label for="manual-reason-{{ $payment->id }}">Alasan refund</label></div>
                            <div class="input-field"><input name="refund_reference" id="manual-reference-{{ $payment->id }}" value="{{ $oldPlatformManualRefund == $payment->id ? old('refund_reference') : '' }}" maxlength="120" required><label for="manual-reference-{{ $payment->id }}">Referensi pengembalian dana</label></div>
                            <button class="btn-small red" onclick="return confirm('Konfirmasi bahwa dana sudah dikembalikan?')">Konfirmasi Refund</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Tidak ada pembayaran manual langganan yang menunggu konfirmasi refund.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $manualRefunds->links('vendor.pagination.materialize') }}
    </div>
</div>
@endsection
