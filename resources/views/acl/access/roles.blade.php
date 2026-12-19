@extends('layouts.app')
@section('title', 'Role & Hak Akses')
@section('content')
@php($oldRoleModal = old('_modal'))
<div class="row valign-wrapper"><div class="col s12 m8"><h4 class="page-title">Role & Hak Akses</h4><p class="grey-text">Atur permission yang melekat pada setiap role organisasi.</p></div>@if($canManageRoles)<div class="col s12 m4 right-align"><a href="#role-create" class="btn modal-trigger"><i class="material-icons left">add</i>Buat Role</a></div>@endif</div>
<div class="card"><div class="card-content"><span class="card-title">Daftar Role</span><div class="responsive-table"><table class="striped highlight js-datatable"><thead><tr><th>Role</th><th>Kode</th><th>Tipe</th><th>Jumlah Permission</th><th>Permission</th><th class="no-sort">Aksi</th></tr></thead><tbody>
@forelse($roles as $role)<tr><td><strong>{{ $role->label }}</strong></td><td>{{ $role->name }}</td><td>{{ $role->is_system ? 'System' : 'Custom' }}</td><td>{{ $role->permissions->count() }}</td><td>@foreach($role->permissions as $permission)<span class="chip">{{ $permission->name }}</span>@endforeach</td><td class="no-wrap">
@if($canManageRoles && $role->name !== 'OWNER' && (!$role->is_system || auth()->user()->hasOrganizationRole(request()->attributes->get('activeOrganization')->id, ['OWNER'])))<a href="#role-edit-{{ $role->id }}" class="btn-small blue-grey modal-trigger">Edit Permission</a>@unless($role->is_system)<form method="POST" action="{{ route('web.access.roles.destroy', $role->id) }}" class="inline-form" onsubmit="return confirm('Hapus role ini?')">@csrf @method('DELETE')<button class="btn-small red">Hapus</button></form>@endunless @else<span class="grey-text">Tidak dapat diubah</span>@endif
</td></tr>@empty<tr><td colspan="6">Belum ada role.</td></tr>@endforelse
</tbody></table></div></div></div>
@if($canManageRoles)<div id="role-create" class="modal"><form method="POST" action="{{ route('web.access.roles.store') }}">@csrf<input type="hidden" name="_modal" value="role-create"><div class="modal-content"><h5>Buat Role</h5>
<div class="input-field"><input name="name" required maxlength="60"><label>Nama Kode (contoh: CONTENT_EDITOR)</label></div><div class="input-field"><input name="label" required maxlength="100"><label>Label</label></div><h6>Permissions</h6><div class="row">
@foreach($permissions as $permission)<div class="col s12 m6"><p><label><input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked(in_array($permission->name, old('permissions', []), true))><span>{{ $permission->name }}</span></label></p></div>@endforeach
</div></div><div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div></form></div>
@foreach($roles as $role)@if($canManageRoles && $role->name !== 'OWNER' && (!$role->is_system || auth()->user()->hasOrganizationRole(request()->attributes->get('activeOrganization')->id, ['OWNER'])))
<div id="role-edit-{{ $role->id }}" class="modal"><form method="POST" action="{{ route('web.access.roles.update', $role->id) }}">@csrf @method('PATCH')<input type="hidden" name="_modal" value="role-edit-{{ $role->id }}"><div class="modal-content"><h5>Edit {{ $role->label }}</h5>
<div class="input-field"><input name="label" value="{{ $oldRoleModal === 'role-edit-'.$role->id ? old('label', $role->label) : $role->label }}" required><label class="active">Label</label></div><input type="hidden" name="permissions_present" value="1"><h6>Permissions</h6><div class="row">
@foreach($permissions as $permission)<div class="col s12 m6"><p><label><input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked(in_array($permission->name, $oldRoleModal === 'role-edit-'.$role->id ? old('permissions', $role->permissions->pluck('name')->all()) : $role->permissions->pluck('name')->all(), true))><span>{{ $permission->name }}</span></label></p></div>@endforeach
</div></div><div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div></form></div>@endif @endforeach
@endif
@endsection
