@extends('layouts.app')
@section('title', 'Detail Organisasi')
@section('content')
<div class="row valign-wrapper">
    <div class="col s12 m8"><h4 class="page-title">{{ $model->name }}</h4><p class="grey-text">Detail organisasi, lokasi operasional, dan keanggotaan.</p></div>
    <div class="col s12 m4 right-align"><a href="{{ route('web.organizations.index') }}" class="btn-flat">Kembali</a></div>
</div>
<div class="row">
    <div class="col s12 m6"><div class="card"><div class="card-content">
        <span class="card-title">Informasi Organisasi</span>
        <p><strong>Nama</strong><br>{{ $model->name }}</p>
        <p><strong>Jenis</strong><br>{{ $model->organization_type ?: '-' }}</p>
        <p><strong>Slug</strong><br>{{ $model->slug }}</p>
        <p><strong>Email</strong><br>{{ $model->email ?: '-' }}</p>
        <p><strong>Telepon</strong><br>{{ $model->phone ?: '-' }}</p>
    </div></div></div>
    <div class="col s12 m6"><div class="card"><div class="card-content">
        <span class="card-title">Lokasi Operasional</span>
        <h3>{{ number_format($model->locations->count()) }}</h3>
        @foreach($model->locations as $location)
            <p><strong>{{ $location->name }}</strong> @if($location->is_primary)<span class="new badge blue" data-badge-caption="Utama"></span>@endif<br><small class="grey-text">{{ $location->code }} · {{ $location->status }}</small></p>
        @endforeach
    </div></div></div>
</div>
<div class="row"><div class="col s12 m6"><div class="card"><div class="card-content">
    <span class="card-title">Keanggotaan</span>
    <h3>{{ number_format($model->members_count) }}</h3>
    <p class="grey-text">Anggota aktif organisasi</p>
    <p><strong>Peran Anda:</strong> {{ $model->pivot->role }}</p>
    <p><strong>Status:</strong> {{ $model->pivot->status }}</p>
    <form method="POST" action="{{ route('web.organizations.switch', $model->id) }}">@csrf<button class="btn">Jadikan Organisasi Aktif</button></form>
</div></div></div></div>
@endsection
