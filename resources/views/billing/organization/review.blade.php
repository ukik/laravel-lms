@extends('layouts.app')
@section('title', 'Verifikasi Pembayaran Manual')
@section('content')
<h4 class="page-title">Verifikasi Pembayaran Manual</h4>
<div class="card"><div class="card-content"><table class="striped responsive-table"><thead><tr><th>Pesanan</th><th>Pemesan</th><th>Organisasi</th><th>Jumlah</th><th>Bukti</th><th>Referensi</th><th>Tindakan</th></tr></thead><tbody>
@forelse($payments as $payment)<tr><td>{{ $payment->order->order_number }}<br><small>{{ $payment->submitted_at?->format('d M Y H:i') }}</small></td><td>{{ $payment->order->user->name }}<br><small>{{ $payment->order->user->email }}</small></td>
<td>{{ $payment->order->organization->name }}</td>
<td>{{ $payment->currency }} {{ number_format((float)$payment->amount, 0, ',', '.') }}</td><td><a href="{{ route('web.billing.platform.proof', $payment->id) }}">Lihat bukti</a></td><td>{{ $payment->transfer_reference ?? '-' }}</td>
<td><form method="POST" action="{{ route('web.billing.platform.review', $payment->id) }}">@csrf<input type="hidden" name="_payment" value="{{ $payment->id }}"><button name="decision" value="APPROVE" class="btn-small green">{{ $payment->status === 'APPROVED' ? 'Coba Ulang Aktivasi' : 'Setujui' }}</button>
@if($payment->status !== 'APPROVED')<div class="input-field"><input name="reason" id="reason-{{ $payment->id }}" value="{{ old('reason') }}" maxlength="1000"><label for="reason-{{ $payment->id }}">Alasan jika ditolak</label></div><button name="decision" value="REJECT" class="btn-small red">Tolak</button>@else<p class="grey-text">Pembayaran sudah disetujui; hanya proses aktivasi yang dapat dicoba ulang.</p>@endif</form></td></tr>
@empty<tr><td colspan="7">Tidak ada pembayaran yang menunggu verifikasi.</td></tr>@endforelse
</tbody></table></div></div>{{ $payments->links('vendor.pagination.materialize') }}

@endsection
