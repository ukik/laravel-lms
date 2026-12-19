@extends('layouts.app')
@section('title', 'Pembayaran Transfer Manual')
@section('content')
<h4 class="page-title">Pembayaran Transfer Manual</h4>
<div class="card"><div class="card-content">
<p>Pesanan <strong>{{ $order->order_number }}</strong></p><h5>{{ $order->currency }} {{ number_format((float)$order->total, 0, ',', '.') }}</h5>
<p>Batas pembayaran: {{ $order->expires_at?->format('d M Y H:i') }}</p>
<h5 class="section">Rekening Tujuan</h5>
@forelse($accounts as $account)<div class="card-panel"><strong>{{ $account['bank'] ?? '-' }}</strong><p>{{ $account['account_name'] ?? '-' }}<br><strong>{{ $account['account_number'] ?? '-' }}</strong></p>@if(!empty($account['instructions']))<p>{{ $account['instructions'] }}</p>@endif</div>@empty<p class="red-text">Rekening transfer belum tersedia.</p>@endforelse
@if($payment->status === 'REJECTED')<div class="card-panel red lighten-5">Bukti sebelumnya ditolak: {{ $payment->rejection_reason }}</div>@endif
@if($payment->status !== 'REVIEW')
<form method="POST" enctype="multipart/form-data" action="{{ route('web.billing.proof.submit', $payment->id) }}">@csrf
<div class="file-field input-field"><div class="btn"><span>Bukti Transfer</span><input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" required></div><div class="file-path-wrapper"><input class="file-path" type="text" placeholder="JPG, PNG, PDF (maks. 5 MB)"></div></div>
<div class="input-field"><input type="text" name="transfer_reference" value="{{ old('transfer_reference') }}" maxlength="120"><label class="{{ old('transfer_reference') ? 'active' : '' }}">Nomor referensi transfer (opsional)</label></div>
<button class="btn">Kirim Bukti Pembayaran</button></form>
@else<p class="green-text">Bukti pembayaran sudah dikirim dan menunggu verifikasi.</p>@endif
</div></div><a href="{{ route('web.billing.index') }}" class="btn-flat">Kembali ke tagihan</a>
@endsection
