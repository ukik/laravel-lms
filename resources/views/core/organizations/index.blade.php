@extends('layouts.app')
@section('title', 'Organisasi')
@section('content')
@php($oldOrganizationModal = old('_modal'))
<h4 class="page-title">Organisasi</h4><p class="grey-text">Pilih dan kelola organisasi yang Anda miliki.</p>
<div class="card"><div class="card-content">
    <span class="card-title">Daftar Organisasi</span>
    <div class="responsive-table"><table class="highlight js-datatable">
        <thead><tr><th>Organisasi</th><th>Jenis</th><th>Lokasi</th><th>Anggota</th><th>Status</th><th class="no-sort">Aksi</th></tr></thead>
        <tbody>
        @foreach($organizations as $organization)
            <tr>
                <td><strong>{{ $organization->name }}</strong><br><small class="grey-text">{{ $organization->email }}</small></td>
                <td>{{ $organization->organization_type ?: '-' }}</td>
                <td>{{ $organization->locations->count() }}</td>
                <td>{{ $organization->members_count }}</td>
                <td>@if((int) session('active_organization_id') === (int) $organization->id)<span class="new badge green" data-badge-caption="Aktif"></span>@else<span class="grey-text">Terdaftar</span>@endif</td>
                <td class="no-wrap">
                    <a href="{{ route('web.organizations.show', $organization->id) }}" class="btn-small blue-grey">Detail</a>
                    <form method="POST" action="{{ route('web.organizations.switch', $organization) }}" class="inline-form">@csrf<button class="btn-small">Buka</button></form>
                    @if($organization->pivot->role === 'OWNER')
                        <a href="#organization-edit-{{ $organization->id }}" class="btn-small blue modal-trigger">Edit</a>
                        <form method="POST" action="{{ route('web.organizations.destroy', $organization->id) }}" class="inline-form" onsubmit="return confirm('Arsipkan organisasi ini? Organisasi tidak akan tampil lagi, tetapi data historis tetap disimpan.')">@csrf @method('DELETE')<button class="btn-small red">Arsip</button></form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div></div>
@foreach($organizations as $organization)
    @if($organization->pivot->role === 'OWNER')
    <div id="organization-edit-{{ $organization->id }}" class="modal">
        <form method="POST" action="{{ route('web.organizations.update', $organization->id) }}">@csrf @method('PATCH')<input type="hidden" name="_modal" value="organization-edit-{{ $organization->id }}">
            <div class="modal-content"><h5>Edit Organisasi</h5>
                <div class="input-field"><input name="name" value="{{ $oldOrganizationModal === 'organization-edit-'.$organization->id ? old('name', $organization->name) : $organization->name }}" required maxlength="150"><label class="active">Nama Organisasi</label></div>
                <div class="input-field"><select name="organization_type" required><option value="PRIVATE" @selected(($oldOrganizationModal === 'organization-edit-'.$organization->id ? old('organization_type', $organization->organization_type) : $organization->organization_type) === 'PRIVATE')>Swasta</option><option value="GOVERNMENT" @selected(($oldOrganizationModal === 'organization-edit-'.$organization->id ? old('organization_type', $organization->organization_type) : $organization->organization_type) === 'GOVERNMENT')>Pemerintah</option><option value="INDIVIDUAL" @selected(($oldOrganizationModal === 'organization-edit-'.$organization->id ? old('organization_type', $organization->organization_type) : $organization->organization_type) === 'INDIVIDUAL')>Perorangan / Bimbel</option></select><label>Jenis Organisasi</label></div>
                <div class="input-field"><input name="slug" value="{{ $oldOrganizationModal === 'organization-edit-'.$organization->id ? old('slug', $organization->slug) : $organization->slug }}" required maxlength="160"><label class="active">Slug</label></div>
                <div class="input-field"><input name="email" type="email" value="{{ $oldOrganizationModal === 'organization-edit-'.$organization->id ? old('email', $organization->email) : $organization->email }}"><label class="active">Email</label></div>
                <div class="input-field"><input name="phone" value="{{ $oldOrganizationModal === 'organization-edit-'.$organization->id ? old('phone', $organization->phone) : $organization->phone }}"><label class="active">Telepon</label></div>
            </div>
            <div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div>
        </form>
    </div>
    @endif
@endforeach
<div class="row"><div class="col s12 m8 l6"><div class="card"><div class="card-content">
    <span class="card-title">Buat Organisasi</span><form method="POST" action="{{ route('web.organizations.store') }}">@csrf<input type="hidden" name="_modal" value="organization-create">
        <div class="input-field"><input name="name" value="{{ ($oldOrganizationModal === 'organization-create' ? old('name') : '') }}" required><label class="{{ old('name') ? 'active' : '' }}">Nama Organisasi</label></div>
        <div class="input-field"><select name="organization_type" required><option value="" disabled @selected(!old('organization_type'))>Pilih jenis organisasi</option><option value="PRIVATE" @selected(old('organization_type') === 'PRIVATE')>Swasta</option><option value="GOVERNMENT" @selected(old('organization_type') === 'GOVERNMENT')>Pemerintah</option><option value="INDIVIDUAL" @selected(old('organization_type') === 'INDIVIDUAL')>Perorangan / Bimbel</option></select><label>Jenis Organisasi</label></div>
        <div class="input-field"><input name="slug" value="{{ ($oldOrganizationModal === 'organization-create' ? old('slug') : '') }}"><label class="{{ old('slug') ? 'active' : '' }}">Slug (opsional)</label></div>
        <div class="input-field"><input name="email" type="email" value="{{ ($oldOrganizationModal === 'organization-create' ? old('email') : '') }}"><label class="{{ old('email') ? 'active' : '' }}">Email (opsional)</label></div>
        <div class="input-field"><input name="phone" value="{{ ($oldOrganizationModal === 'organization-create' ? old('phone') : '') }}"><label class="{{ old('phone') ? 'active' : '' }}">Telepon (opsional)</label></div>
        <button class="btn">Buat Organisasi</button>
    </form>
</div></div></div></div>
@endsection
