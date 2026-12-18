@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="row">
    <div class="col s12 m8">
        <span class="grey-text text-small">ORGANISASI AKTIF</span>
        <h4 class="page-title">{{ $organization->name }}</h4>
        <p class="grey-text">{{ $organization->slug }}</p>
    </div>
    <div class="col s12 m4 right-align">
        <a href="{{ route('web.organizations.index') }}" class="btn-flat blue-text">
            <i class="material-icons left">swap_horiz</i>Ganti Organisasi
        </a>
    </div>
</div>
<div class="row">
    <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Kursus Anda</span><h3>{{ $courses }}</h3></div></div></div>
    <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Langganan</span><h5>{{ $subscription?->effective_status ?? 'NONE' }}</h5><p>{{ $subscription?->plan?->name ?? 'Belum ada paket aktif' }}</p></div></div></div>
    <div class="col s12 m4"><div class="card"><div class="card-content"><span class="grey-text">Peran Anda</span><h5>{{ auth()->user()->organizations()->whereKey($organization->id)->first()?->pivot?->role ?? '-' }}</h5></div></div></div>
</div>
<div class="row">
    <div class="col s12 l6"><div class="card"><div class="card-content"><span class="card-title">Pengumuman Terbaru</span>
        @forelse($announcements as $announcement)<div class="divider"></div><p><strong>{{ $announcement->title }}</strong><br><span class="grey-text text-small">{{ $announcement->created_at?->format('d M Y H:i') }}</span></p>@empty<p class="grey-text">Belum ada pengumuman.</p>@endforelse
    </div></div></div>
    <div class="col s12 l6"><div class="card"><div class="card-content"><span class="card-title">Pesanan Terbaru</span>
        @forelse($orders as $order)<div class="divider"></div><div class="row" style="margin:10px 0"><div class="col s8"><strong>{{ $order->order_number }}</strong><br><span class="grey-text text-small">{{ $order->created_at?->format('d M Y H:i') }}</span></div><div class="col s4 right-align">{{ $order->effective_status }}</div></div>@empty<p class="grey-text">Belum ada pesanan.</p>@endforelse
    </div></div></div>
</div>
@endsection