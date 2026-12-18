@extends('layouts.app')
@section('title', 'Organisasi')
@section('content')
<h4 class="page-title">Organisasi</h4><p class="grey-text">Pilih organisasi yang ingin Anda kelola.</p>
<div class="row">
@forelse($organizations as $organization)
    <div class="col s12 m6"><div class="card"><div class="card-content">
        <span class="card-title">{{ $organization->name }}</span><p class="grey-text">{{ $organization->slug }}</p><p>{{ $organization->members_count }} anggota</p>
        @if((int) session('active_organization_id') === (int) $organization->id)<span class="new badge green" data-badge-caption="Aktif"></span>@endif
    </div><div class="card-action"><form method="POST" action="{{ route('web.organizations.switch', $organization) }}">@csrf<button class="btn">Buka Organisasi</button></form></div></div></div>
@empty<div class="col s12"><p class="grey-text">Anda belum tergabung dalam organisasi.</p></div>@endforelse
</div>
<div class="row"><div class="col s12 m8 l6"><div class="card"><div class="card-content">
    <span class="card-title">Buat Organisasi</span><form method="POST" action="{{ route('web.organizations.store') }}">@csrf
        <div class="input-field"><input name="name" value="{{ old('name') }}" required><label>Nama Organisasi</label></div>
        <div class="input-field"><input name="slug" value="{{ old('slug') }}"><label>Slug (opsional)</label></div>
        <div class="input-field"><input name="email" type="email" value="{{ old('email') }}"><label>Email (opsional)</label></div>
        <div class="input-field"><input name="phone" value="{{ old('phone') }}"><label>Telepon (opsional)</label></div>
        <button class="btn">Buat Organisasi</button>
    </form>
</div></div></div></div>
@endsection