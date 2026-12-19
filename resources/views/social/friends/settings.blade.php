@extends('layouts.app')
@section('title', 'Privasi Sosial')
@section('content')
<h4 class="page-title">Privasi & Keamanan Sosial</h4>
<div class="row"><div class="col s12 l7"><div class="card"><div class="card-content">
    <span class="card-title">Pengaturan Privasi</span>
    <form method="POST" action="{{ route('web.friends.settings.update') }}">@csrf @method('PUT')
        <p><label><input type="checkbox" name="is_discoverable" value="1" {{ $settings->is_discoverable ? 'checked' : '' }}><span>Izinkan profil saya ditemukan melalui pencarian</span></label></p>
        <p><label><input type="checkbox" name="allow_friend_requests" value="1" {{ $settings->allow_friend_requests ? 'checked' : '' }}><span>Izinkan pengguna mengirim permintaan pertemanan</span></label></p>
        <p class="grey-text text-small">Pengguna yang sudah menjadi teman tetap dapat melihat profil Anda meskipun pencarian dinonaktifkan.</p>
        <button class="btn" type="submit">Simpan Pengaturan</button>
    </form>
</div></div></div>
<div class="col s12 l5"><div class="card"><div class="card-content"><span class="card-title">Pengguna Diblokir</span>
    <ul class="collection">
    @forelse($blockedUsers as $blocked)
        <li class="collection-item"><strong>{{ $blocked->name }}</strong><form class="right" method="POST" action="{{ route('web.friends.unblock',$blocked->id) }}">@csrf @method('DELETE')<button class="btn-flat" type="submit">Buka Blokir</button></form></li>
    @empty<li class="collection-item grey-text">Belum ada pengguna yang diblokir.</li>@endforelse
    </ul>
</div></div></div></div>
@endsection