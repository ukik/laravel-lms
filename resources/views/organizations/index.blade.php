@extends('layouts.app')
@section('title', 'Organisasi')
@section('content')
<h4 class="page-title">Organisasi</h4><p class="grey-text">Pilih organisasi yang ingin Anda kelola.</p>
<div class="card"><div class="card-content">
    <span class="card-title">Daftar Organisasi</span>
    <div class="responsive-table"><table class="highlight js-datatable">
        <thead><tr><th>Organisasi</th><th>Slug</th><th>Anggota</th><th>Status</th><th class="no-sort">Aksi</th></tr></thead>
        <tbody>
        @foreach($organizations as $organization)
            <tr>
                <td><strong>{{ $organization->name }}</strong></td>
                <td>{{ $organization->slug }}</td>
                <td>{{ $organization->members_count }}</td>
                <td>@if((int) session('active_organization_id') === (int) $organization->id)<span class="new badge green" data-badge-caption="Aktif"></span>@else<span class="grey-text">Terdaftar</span>@endif</td>
                <td><form method="POST" action="{{ route('web.organizations.switch', $organization) }}">@csrf<button class="btn-small">Buka</button></form></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div></div>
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