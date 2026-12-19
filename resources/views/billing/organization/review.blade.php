@extends('layouts.app')
@section('title', 'Verifikasi Pembayaran Manual')
@section('content')
@php($oldPaymentDecision = old('_payment'))
<h4 class="page-title">Verifikasi Pembayaran Manual</h4>
<div class="card"><div class="card-content"><table class="striped responsive-table"><thead><tr><th>Pesanan</th><th>Pemesan</th>@if($scope === 'platform')<th>Organisasi</th>@endif<th>Jumlah</th><th>Bukti</th><th>Referensi</th><th>Tindakan</th></tr></thead><tbody>
@forelse($payments as $payment)<tr><td>{{ $payment->order->order_number }}<br><small>{{ $payment->submitted_at?->format('d M Y H:i') }}</small></td><td>{{ $payment->order->user->name }}<br><small>{{ $payment->order->user->email }}</small></td>
@if($scope === 'platform')<td>{{ $payment->order->organization->name }}</td>@endif
<td>{{ $payment->currency }} {{ number_format((float)$payment->amount, 0, ',', '.') }}</td><td><a href="{{ route($scope === 'platform' ? 'web.billing.platform.proof' : 'web.billing.proof', $payment->id) }}">Lihat bukti</a></td><td>{{ $payment->transfer_reference ?? '-' }}</td>
<td><form method="POST" action="{{ route($scope === 'platform' ? 'web.billing.platform.review' : 'web.billing.review', $payment->id) }}">@csrf<input type="hidden" name="_payment" value="{{ $payment->id }}"><button name="decision" value="APPROVE" class="btn-small green">{{ $payment->status === 'APPROVED' ? 'Coba Ulang Aktivasi' : 'Setujui' }}</button>
@if($payment->status !== 'APPROVED')<div class="input-field"><input name="reason" id="reason-{{ $payment->id }}" value="{{ $oldPaymentDecision == $payment->id ? old('reason') : '' }}" maxlength="1000"><label for="reason-{{ $payment->id }}">Alasan jika ditolak</label></div><button name="decision" value="REJECT" class="btn-small red">Tolak</button>@else<p class="grey-text">Pembayaran sudah disetujui; hanya proses aktivasi yang dapat dicoba ulang.</p>@endif</form></td></tr>
@empty<tr><td colspan="{{ $scope === 'platform' ? 7 : 6 }}">Tidak ada pembayaran yang menunggu verifikasi.</td></tr>@endforelse
</tbody></table></div></div>{{ $payments->links('vendor.pagination.materialize') }}

@endsection
