@extends('layouts.app')
@section('title', 'Verifikasi Pembayaran Manual')
@section('content')
@php($oldPaymentDecision = old('_payment'))
@php($oldManualRefund = old('_refund_payment'))
<h4 class="page-title">Verifikasi Pembayaran Manual</h4>
<div class="card"><div class="card-content"><table class="striped responsive-table"><thead><tr><th>Pesanan</th><th>Pemesan</th>@if($scope === 'platform')<th>Organisasi</th>@endif<th>Jumlah</th><th>Bukti</th><th>Referensi</th><th>Tindakan</th></tr></thead><tbody>
@forelse($payments as $payment)<tr><td>{{ $payment->order->order_number }}<br><small>{{ $payment->submitted_at?->format('d M Y H:i') }}</small></td><td>{{ $payment->order->user->name }}<br><small>{{ $payment->order->user->email }}</small></td>
@if($scope === 'platform')<td>{{ $payment->order->organization->name }}</td>@endif
<td>{{ $payment->currency }} {{ number_format((float)$payment->amount, 0, ',', '.') }}</td><td><a href="{{ route($scope === 'platform' ? 'web.billing.platform.proof' : 'web.billing.proof', $payment->id) }}">Lihat bukti</a></td><td>{{ $payment->transfer_reference ?? '-' }}</td>
<td><form method="POST" action="{{ route($scope === 'platform' ? 'web.billing.platform.review' : 'web.billing.review', $payment->id) }}">@csrf<input type="hidden" name="_payment" value="{{ $payment->id }}"><button name="decision" value="APPROVE" class="btn-small green">{{ $payment->status === 'APPROVED' ? 'Coba Ulang Aktivasi' : 'Setujui' }}</button>
@if($payment->status !== 'APPROVED')<div class="input-field"><input name="reason" id="reason-{{ $payment->id }}" value="{{ $oldPaymentDecision == $payment->id ? old('reason') : '' }}" maxlength="1000"><label for="reason-{{ $payment->id }}">Alasan jika ditolak</label></div><button name="decision" value="REJECT" class="btn-small red">Tolak</button>@else<p class="grey-text">Pembayaran sudah disetujui; hanya proses aktivasi yang dapat dicoba ulang.</p>@endif</form></td></tr>
@empty<tr><td colspan="{{ $scope === 'platform' ? 7 : 6 }}">Tidak ada pembayaran yang menunggu verifikasi.</td></tr>@endforelse
</tbody></table></div></div>{{ $payments->links('vendor.pagination.materialize') }}

@if($scope === 'organization')
<div class="card">
    <div class="card-content">
        <span class="card-title">Konfirmasi Refund Manual Pembelian Kursus</span>
        <p class="grey-text">Konfirmasi hanya setelah dana benar-benar dikembalikan kepada peserta.</p>
        <table class="striped responsive-table">
            <thead><tr><th>Pesanan</th><th>Pembayar</th><th>Jumlah</th><th>Tanggal Bayar</th><th>Konfirmasi</th></tr></thead>
            <tbody>
            @forelse($manualRefunds as $payment)
                <tr>
                    <td>{{ $payment->order->order_number }}</td>
                    <td>{{ $payment->order->user->name }}<br><small>{{ $payment->order->user->email }}</small></td>
                    <td>{{ $payment->currency }} {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                    <td>{{ $payment->paid_at?->format('d M Y H:i') ?? '-' }}</td>
                    <td>
                        <form method="POST" action="{{ route('web.billing.confirm-refund', $payment->id) }}">
                            @csrf<input type="hidden" name="_refund_payment" value="{{ $payment->id }}">
                            <div class="input-field"><input name="reason" id="refund-reason-{{ $payment->id }}" value="{{ $oldManualRefund == $payment->id ? old('reason') : '' }}" maxlength="1000" required><label for="refund-reason-{{ $payment->id }}">Alasan refund</label></div>
                            <div class="input-field"><input name="refund_reference" id="refund-reference-{{ $payment->id }}" value="{{ $oldManualRefund == $payment->id ? old('refund_reference') : '' }}" maxlength="120" required><label for="refund-reference-{{ $payment->id }}">Referensi pengembalian dana</label></div>
                            <button class="btn-small red" onclick="return confirm('Konfirmasi bahwa dana sudah dikembalikan?')">Konfirmasi Refund</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada pembayaran manual yang menunggu konfirmasi refund.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $manualRefunds->links('vendor.pagination.materialize') }}
    </div>
</div>
@endif
@endsection
