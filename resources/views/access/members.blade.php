@extends('layouts.app')
@section('title', 'Anggota Organisasi')
@section('content')
@php($oldMemberRoleModal = old('_modal'))
@php($oldMemberRoleModal = old('_modal'))
@php($canManageMembers = auth()->user()->hasOrganizationPermission(request()->attributes->get('activeOrganization')->id, 'member.manage'))
@php($canAssignAdmin = auth()->user()->hasOrganizationRole(request()->attributes->get('activeOrganization')->id, ['OWNER']))
<h4 class="page-title">Anggota Organisasi</h4><p class="grey-text">Kelola anggota dan peran dalam organisasi aktif.</p>
<div class="card"><div class="card-content">
    <table class="highlight responsive-table js-datatable"><thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Bergabung</th>@if($canManageMembers)<th>Aksi</th>@endif</tr></thead><tbody>
    @forelse($members as $member)
        <tr><td>{{ $member->name }}</td><td>{{ $member->email }}</td><td>{{ $member->pivot->role }}</td><td>{{ $member->pivot->joined_at ? \Illuminate\Support\Carbon::parse($member->pivot->joined_at)->format('d M Y') : '—' }}</td>
        @if($canManageMembers)<td>@if($member->pivot->role !== 'OWNER')<a href="#member-role-{{ $member->id }}" class="btn-flat blue-text modal-trigger">Ubah Role</a>@if((int) $member->id !== (int) auth()->id())<form method="POST" action="{{ route('web.access.members.remove', $member->id) }}" class="inline-form" onsubmit="return confirm('Nonaktifkan anggota ini dari organisasi?')">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus</button></form>@endif@else<span class="grey-text">Pemilik</span>@endif</td>@endif</tr>
    @empty<tr><td colspan="{{ $canManageMembers ? 5 : 4 }}" class="center grey-text">Belum ada anggota.</td></tr>@endforelse
    </tbody></table>
</div></div>

@if($canManageMembers)<div class="card"><div class="card-content"><span class="card-title">Tambah Anggota</span>
    <form method="POST" action="{{ route('web.access.members.add') }}">@csrf<input type="hidden" name="_modal" value="member-create">
        <div class="row">
            <div class="input-field col s12 m6"><input type="email" name="email" value="{{ $oldMemberRoleModal === 'member-create' ? old('email') : '' }}" required><label class="{{ $oldMemberRoleModal === 'member-create' && old('email') ? 'active' : '' }}">Email pengguna terdaftar</label></div>
            <div class="input-field col s12 m6"><select name="role_id" class="js-searchable" required><option value="" disabled {{ $oldMemberRoleModal === 'member-create' && old('role_id') ? '' : 'selected' }}>Pilih role</option>@foreach($roles->reject(fn ($role) => $role->name === 'OWNER' || (!$canAssignAdmin && $role->name === 'ADMIN')) as $role)<option value="{{ $role->id }}" @selected(($oldMemberRoleModal === 'member-create' ? old('role_id') : null) == $role->id)>{{ $role->label }} ({{ $role->name }})</option>@endforeach</select><label>Role</label></div>
        </div>
        <button class="btn"><i class="material-icons left">person_add</i>Tambah Anggota</button>
    </form>
</div></div>

@foreach($members as $member)
@if($member->pivot->role !== 'OWNER')
<div id="member-role-{{ $member->id }}" class="modal"><form method="POST" action="{{ route('web.access.members.role', $member->id) }}">@csrf @method('PUT')<input type="hidden" name="_modal" value="member-role-{{ $member->id }}">
    <div class="modal-content"><h5>Ubah Role · {{ $member->name }}</h5>
        <div class="input-field"><select name="role_id" required>@foreach($roles->where('name', '!=', 'OWNER') as $role)<option value="{{ $role->id }}" @selected(($oldMemberRoleModal === 'member-role-'.$member->id ? old('role_id', $member->pivot->role_id) : $member->pivot->role_id) == $role->id)>{{ $role->label }} ({{ $role->name }})</option>@endforeach</select><label>Role Organisasi</label></div>
        <p class="grey-text text-small">Role ADMIN hanya dapat diberikan oleh OWNER.</p>
    </div><div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div>
</form></div>
@endif
@endforeach
@endif
@endsection