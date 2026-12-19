@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
<div class="row">
    <div class="col s8"><h4 class="page-title">Notifikasi</h4><p class="grey-text">Pembaruan aktivitas belajar, diskusi, dan pertemanan.</p></div>
    <div class="col s4 right-align">
        <form method="POST" action="{{ route('web.notifications.read-all') }}">@csrf @method('PATCH')
            <button class="btn-flat" type="submit">Tandai semua dibaca</button>
        </form>
    </div>
</div>
<div class="card">
    <ul class="collection">
        @forelse($notifications as $notification)
            <li class="collection-item {{ $notification->read_at ? '' : 'blue lighten-5' }}">
                <form method="POST" action="{{ route('web.notifications.read', $notification->id) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn-flat left-align" style="width:100%;height:auto;text-transform:none;white-space:normal;padding:8px 0">
                        <strong>{{ $notification->data['title'] ?? 'Notifikasi' }}</strong>
                        <p style="margin:4px 0">{{ $notification->data['message'] ?? '' }}</p>
                        <small class="grey-text">{{ $notification->created_at->format('d M Y H:i') }} · {{ $notification->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</small>
                    </button>
                </form>
            </li>
        @empty
            <li class="collection-item grey-text">Belum ada notifikasi.</li>
        @endforelse
    </ul>
    <div class="card-content">{{ $notifications->links('vendor.pagination.materialize') }}</div>
</div>
@endsection
