@extends('layouts.app')
@section('title', 'Teman Saya')
@section('content')
<div class="row"><div class="col s8"><h4 class="page-title">Teman Saya</h4><p class="grey-text">Daftar koneksi pertemanan Anda.</p></div><div class="col s4 right-align"><a href="{{ route('web.friends.people') }}" class="btn"><i class="material-icons left">person_add</i>Temukan</a></div></div>
<div class="card"><div class="card-content">
    <div class="row">
    @forelse($friends as $friendship)
        @php($friend = (int) $friendship->requester_id === (int) auth()->id() ? $friendship->addressee : $friendship->requester)
        <div class="col s12 m6 l4"><div class="card-panel" style="margin:6px 0">
            <div class="row valign-wrapper" style="margin-bottom:8px"><div class="col s2"><div class="profile-avatar">{{ strtoupper(substr($friend->name,0,1)) }}</div></div><div class="col s10"><strong>{{ $friend->name }}</strong><div class="grey-text text-small">Teman</div></div></div>
            <a href="{{ route('web.friends.profile',$friend->id) }}" class="btn-flat">Profil</a>
            <form class="inline-form" method="POST" action="{{ route('web.friends.unfriend',$friend->id) }}" onsubmit="return confirm('Hapus pengguna ini dari daftar teman?')">@csrf @method('DELETE')<button class="btn-flat red-text" type="submit">Hapus Teman</button></form>
            <form class="inline-form" method="POST" action="{{ route('web.friends.block',$friend->id) }}" onsubmit="return confirm('Blokir pengguna ini?')">@csrf<button class="btn-flat red-text" type="submit">Blokir</button></form>
        </div></div>
    @empty
        <div class="col s12 grey-text">Anda belum memiliki teman. Temukan pengguna lain untuk memulai.</div>
    @endforelse
    </div>
</div><div class="card-content">{{ $friends->links('vendor.pagination.materialize') }}</div></div>
@endsection