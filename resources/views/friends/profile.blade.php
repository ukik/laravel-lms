@extends('layouts.app')
@section('title', 'Profil Pengguna')
@section('content')
<div class="row"><div class="col s12"><a href="{{ url()->previous() }}" class="btn-flat"><i class="material-icons left">arrow_back</i>Kembali</a></div></div>
<div class="card"><div class="card-content center-align">
    <div class="profile-avatar" style="width:76px;height:76px;margin:0 auto 14px;font-size:1.8rem">{{ strtoupper(substr($profile->name,0,1)) }}</div>
    <h4 style="margin:8px 0">{{ $profile->name }}</h4><p class="grey-text">Bergabung {{ $profile->created_at->format('M Y') }}</p>
    <h5>{{ number_format($friendCount) }} <small class="grey-text">Teman</small></h5>
    @if($isFriend)
        <span class="new badge green" data-badge-caption="Teman"></span>
        <form method="POST" action="{{ route('web.friends.unfriend',$profile->id) }}" style="margin-top:20px">@csrf @method('DELETE')<button class="btn-flat red-text" type="submit">Hapus Teman</button></form>
    @elseif($relation?->status === 'PENDING' && (int) $relation->requester_id === (int) auth()->id())
        <p class="grey-text">Permintaan pertemanan menunggu konfirmasi.</p>
        <form method="POST" action="{{ route('web.friends.cancel',$relation) }}">@csrf @method('DELETE')<button class="btn-flat" type="submit">Batalkan Permintaan</button></form>
    @elseif($relation?->status === 'PENDING')
        <a href="{{ route('web.friends.requests') }}" class="btn">Tinjau Permintaan</a>
    @elseif($canRequest)
        <form class="inline-form" method="POST" action="{{ route('web.friends.send',$profile->id) }}">@csrf<button class="btn" type="submit">Tambah Teman</button></form>
    @else
        <p class="grey-text">Pengguna ini tidak menerima permintaan pertemanan.</p>
    @endif
    <form method="POST" action="{{ route('web.friends.block',$profile->id) }}" style="margin-top:12px" onsubmit="return confirm('Blokir pengguna ini?')">@csrf<button class="btn-flat red-text" type="submit">Blokir Pengguna</button></form>
</div></div>
@endsection