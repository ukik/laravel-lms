@extends('layouts.app')
@section('title', 'Temukan Teman')
@section('content')
<div class="row">
    <div class="col s12 m8"><h4 class="page-title">Temukan Teman</h4><p class="grey-text">Cari pengguna LMS dan bangun komunitas belajar.</p></div>
    <div class="col s12 m4 right-align"><a href="{{ route('web.friends.index') }}" class="btn-flat">Teman Saya</a> <a href="{{ route('web.friends.requests') }}" class="btn-flat">Permintaan</a> <a href="{{ route('web.friends.settings') }}" class="btn-flat">Privasi</a></div>
</div>
<div class="card"><div class="card-content">
    <form method="GET" action="{{ route('web.friends.people') }}">
        <div class="input-field"><input id="q" name="q" value="{{ $query }}" maxlength="150"><label for="q" class="{{ $query !== '' ? 'active' : '' }}">Cari nama pengguna</label></div>
        <button class="btn" type="submit"><i class="material-icons left">search</i>Cari</button>
        @if($query !== '')<a href="{{ route('web.friends.people') }}" class="btn-flat">Reset</a>@endif
    </form>
</div></div>
<div class="row">
@forelse($people as $person)
    @php($relation = $friendStatuses[$person->id] ?? null)
    <div class="col s12 m6 l4"><div class="card"><div class="card-content">
        <div class="row valign-wrapper" style="margin-bottom:0"><div class="col s2"><div class="profile-avatar">{{ strtoupper(substr($person->name,0,1)) }}</div></div><div class="col s10"><strong>{{ $person->name }}</strong><div class="grey-text text-small">Anggota LMS</div></div></div>
        <div style="margin-top:16px">
            <a href="{{ route('web.friends.profile',$person->id) }}" class="btn-flat">Lihat Profil</a>
            @if(!$relation)
                @if($person->socialSettings?->allow_friend_requests ?? true)
                    <form class="inline-form" method="POST" action="{{ route('web.friends.send',$person->id) }}">@csrf<button class="btn-small" type="submit">Tambah Teman</button></form>
                @else
                    <span class="grey-text text-small">Tidak menerima permintaan teman</span>
                @endif
            @elseif($relation['status'] === 'ACCEPTED')
                <span class="new badge green" data-badge-caption="Teman"></span>
            @elseif($relation['status'] === 'PENDING' && $relation['outgoing'])
                <span class="grey-text text-small">Menunggu konfirmasi</span>
            @elseif($relation['status'] === 'PENDING')
                <a class="btn-small" href="{{ route('web.friends.requests') }}">Terima permintaan</a>
            @else
                @if($person->socialSettings?->allow_friend_requests ?? true)
                    <form class="inline-form" method="POST" action="{{ route('web.friends.send',$person->id) }}">@csrf<button class="btn-small" type="submit">Tambah Lagi</button></form>
                @else
                    <span class="grey-text text-small">Tidak menerima permintaan teman</span>
                @endif
            @endif
        </div>
    </div></div></div>
@empty
    <div class="col s12"><div class="card"><div class="card-content grey-text">Tidak ada pengguna yang cocok atau belum ada pengguna yang dapat ditemukan.</div></div></div>
@endforelse
</div>
<div class="center-align">{{ $people->links('vendor.pagination.materialize') }}</div>
@endsection