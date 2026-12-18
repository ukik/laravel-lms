@extends('layouts.app')
@section('title', 'Role & Hak Akses')
@section('content')
<div class="row valign-wrapper"><div class="col s12 m8"><h4 class="page-title">Role & Hak Akses</h4><p class="grey-text">Atur permission yang melekat pada setiap role organisasi.</p></div><div class="col s12 m4 right-align"><a href="#role-create" class="btn modal-trigger"><i class="material-icons left">add</i>Buat Role</a></div></div>
<div class="row">
@forelse($roles as $role)
    <div class="col s12 l6"><div class="card"><div class="card-content">
        <span class="card-title">{{ $role->label }} @if($role->is_system)<span class="new badge blue-grey" data-badge-caption="System"></span>@endif</span>
        <p class="grey-text">{{ $role->name }}</p>
        <div class="divider" style="margin:14px 0"></div>
        <p class="grey-text text-small">Hak akses ({{ $role->permissions->count() }})</p>
        @forelse($role->permissions as $permission)<div class="chip">{{ $permission->name }}</div>@empty<span class="grey-text">Tidak ada permission.</span>@endforelse
    </div>
    @if($role->name !== 'OWNER' && (!$role->is_system || auth()->user()->hasOrganizationRole(request()->attributes->get('activeOrganization')->id, ['OWNER'])))
    <div class="card-action"><a href="#role-edit-{{ $role->id }}" class="modal-trigger">Edit Permission</a>
        @unless($role->is_system)<form method="POST" action="{{ route('web.access.roles.destroy', $role->id) }}" class="inline-form" onsubmit="return confirm('Hapus role ini?')">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus</button></form>@endunless
    </div>
    @endif
    </div></div>
@empty<div class="col s12"><p class="grey-text">Belum ada role.</p></div>@endforelse
</div>

<div id="role-create" class="modal"><form method="POST" action="{{ route('web.access.roles.store') }}">@csrf
    <div class="modal-content"><h5>Buat Role</h5>
        <div class="input-field"><input name="name" required maxlength="60"><label>Nama Kode (contoh: CONTENT_EDITOR)</label></div>
        <div class="input-field"><input name="label" required maxlength="100"><label>Label</label></div>
        <h6>Permissions</h6><div class="row">
            @foreach($permissions as $permission)<div class="col s12 m6"><p><label><input type="checkbox" name="permissions[]" value="{{ $permission->name }}"><span>{{ $permission->name }}</span></label></p></div>@endforeach
        </div>
    </div><div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div>
</form></div>

@foreach($roles as $role)
@if($role->name !== 'OWNER' && (!$role->is_system || auth()->user()->hasOrganizationRole(request()->attributes->get('activeOrganization')->id, ['OWNER'])))
<div id="role-edit-{{ $role->id }}" class="modal"><form method="POST" action="{{ route('web.access.roles.update', $role->id) }}">@csrf @method('PATCH')
    <div class="modal-content"><h5>Edit {{ $role->label }}</h5>
        <div class="input-field"><input name="label" value="{{ $role->label }}" required><label class="active">Label</label></div>
        <input type="hidden" name="permissions_present" value="1">
        <h6>Permissions</h6><div class="row">
            @foreach($permissions as $permission)<div class="col s12 m6"><p><label><input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked($role->permissions->contains('name', $permission->name))><span>{{ $permission->name }}</span></label></p></div>@endforeach
        </div>
    </div><div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div>
</form></div>
@endif
@endforeach
@endsection