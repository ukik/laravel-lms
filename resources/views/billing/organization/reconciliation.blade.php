@extends('layouts.app')
@section('title', 'Rekonsiliasi Chargeback')
@section('content')
<h4 class="page-title">Rekonsiliasi Sengketa Pembayaran</h4>
<p class="grey-text">Halaman ini hanya untuk meninjau chargeback yang dilaporkan Midtrans. Aplikasi tidak menyediakan pengajuan atau pemrosesan refund.</p>
<div class="card">
    <div class="card-content">
        <table class="striped responsive-table">
            <thead><tr><th>Pesanan</th><th>Organisasi</th><th>Pembayar</th><th>Jumlah</th><th>Status Gateway</th><th>Tindakan</th></tr></thead>
            <tbody>
            @forelse($payments as $payment)
                @php($gatewayStatus = strtolower((string) data_get($payment->gateway_payload, 'transaction_status')))
                @if(in_array($gatewayStatus, ['chargeback', 'partial_chargeback'], true) || data_get($payment->gateway_payload, 'late_payment') || in_array($gatewayStatus, ['refund', 'partial_refund'], true) || data_get($payment->gateway_payload, 'unsupported_order_type'))
                <tr>
                    <td>{{ $payment->order->order_number }}</td>
                    <td>{{ $payment->order->organization->name }}</td>
                    <td>{{ $payment->order->user->name }}</td>
                    <td>{{ $payment->currency }} {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                    <td>{{ data_get($payment->gateway_payload, 'late_payment') ? 'LATE PAYMENT' : strtoupper($gatewayStatus) }}</td>
                    <td>
                        @if(data_get($payment->gateway_payload, 'late_payment'))
                            <span class="grey-text">Pembayaran diterima setelah invoice kedaluwarsa. Akses tidak diaktifkan otomatis; perlu pemeriksaan manual.</span>
                        @elseif(in_array($gatewayStatus, ['refund', 'partial_refund'], true))
                            <span class="grey-text">Gateway melaporkan perubahan transaksi. Tidak ada tindakan refund di aplikasi; periksa status transaksi pada dashboard penyedia.</span>
                        @elseif(data_get($payment->gateway_payload, 'unsupported_order_type'))
                            <span class="orange-text">Order legacy {{ data_get($payment->gateway_payload, 'unsupported_order_type') }} dikarantina. Tidak ada aktivasi enrollment; tindak lanjuti transaksi melalui prosedur operasional di luar LMS.</span>
                        @else
                        @if(data_get($payment->gateway_payload, 'operator_reconciliation'))
                            <small class="display-block">Catatan terakhir: {{ data_get($payment->gateway_payload, 'operator_reconciliation.outcome') }} — {{ data_get($payment->gateway_payload, 'operator_reconciliation.reference') }}</small>
                        @endif
                        <form method="POST" action="{{ route('web.billing.platform.reconcile', $payment->id) }}">
                            @csrf
                            <input type="hidden" name="outcome" value="{{ $gatewayStatus === 'partial_chargeback' ? 'PARTIAL_CHARGEBACK_RECORDED' : 'CHARGEBACK_CONFIRMED' }}">
                            @if($gatewayStatus === 'partial_chargeback')
                                <div class="input-field">
                                    <input type="number" name="chargeback_amount" id="chargeback-amount-{{ $payment->id }}" min="0.01" max="{{ (float) $payment->amount }}" step="0.01" required>
                                    <label for="chargeback-amount-{{ $payment->id }}">Nominal chargeback sebagian</label>
                                </div>
                            @endif
                            <div class="input-field">
                                <input name="reason" id="chargeback-reason-{{ $payment->id }}" maxlength="1000" required>
                                <label for="chargeback-reason-{{ $payment->id }}">Catatan pemeriksaan</label>
                            </div>
                            <div class="input-field">
                                <input name="reference" id="chargeback-reference-{{ $payment->id }}" maxlength="120" required>
                                <label for="chargeback-reference-{{ $payment->id }}">Referensi chargeback Midtrans</label>
                            </div>
                            <button class="btn-small red" onclick="return confirm('Catat hasil pemeriksaan chargeback?')">Catat Chargeback</button>
                        </form>
                        @if($gatewayStatus === 'partial_chargeback')
                            <small class="grey-text">Pencatatan chargeback sebagian tidak mengubah akses otomatis. Kasus tetap memerlukan keputusan operasional.</small>
                        @endif
                        @endif
                    </td>
                </tr>
                @endif
            @empty
                <tr><td colspan="6">Tidak ada transaksi yang perlu ditinjau.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $payments->links('vendor.pagination.materialize') }}
    </div>
</div>
@endsection
