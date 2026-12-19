@extends('layouts.app')
@section('title', 'Global ACL')
@section('content')
<div class="row valign-wrapper">
    <div class="col s12 m8">
        <h4 class="page-title">Global Access Control</h4>
        <p class="grey-text">Kelola role dan hak akses tingkat platform. Role di sini tidak memberikan membership atau akses organisasi.</p>
    </div>
</div>

@if($canManage)
<div class="card">
    <div class="card-content">
        <span class="card-title">Buat Global Role</span>
        <form method="POST" action="{{ route('web.acl.global.roles.store') }}">
            @csrf
            <div class="row">
                <div class="input-field col s12 m4"><input name="name" maxlength="60" required><label>Kode role</label></div>
                <div class="input-field col s12 m4"><input name="label" maxlength="100" required><label>Nama role</label></div>
            </div>
            <h6>Global permissions</h6>
            <div class="row">
                @foreach($permissions as $permission)
                    <div class="col s12 m6 l4"><p><label><input type="checkbox" name="permissions[]" value="{{ $permission->name }}"><span>{{ $permission->name }}</span></label></p><small class="grey-text">{{ $permission->description }}</small></div>
                @endforeach
            </div>
            <button class="btn">Buat Role</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-content">
        <span class="card-title">Penugasan Global Role</span>
        <form method="GET" action="{{ route('web.acl.global') }}" class="row" style="margin-bottom:0">
            <div class="input-field col s12 m8"><input name="q" value="{{ request('q') }}" placeholder="Cari nama atau email pengguna"><label class="active">Cari pengguna</label></div>
            <div class="col s12 m4"><button class="btn-flat blue-text" type="submit">Cari</button><a class="btn-flat" href="{{ route('web.acl.global') }}">Reset</a></div>
        </form>
        <form method="POST" action="{{ route('web.acl.global.assignments.store') }}">
            @csrf
            <div class="row">
                <div class="input-field col s12 m5"><select class="js-searchable" name="user_id" required><option value="" disabled selected>Pilih pengguna</option>@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }} — {{ $user->email }}</option>@endforeach</select><label>Pengguna (hasil pencarian, 25 per halaman)</label></div>
                <div class="input-field col s12 m5"><select name="role_id" required><option value="" disabled selected>Pilih role</option>@foreach($roles as $role)<option value="{{ $role->id }}">{{ $role->label }} ({{ $role->name }})</option>@endforeach</select><label>Global role</label></div>
                <div class="col s12 m2"><button class="btn">Berikan</button></div>
            </div>
        </form>
        <div class="section">{{ $users->links() }}</div>
    </div>
</div>

@endif

@foreach($roles as $role)
<div class="card">
    <div class="card-content">
        <div class="row valign-wrapper">
            <div class="col s8"><span class="card-title">{{ $role->label }}</span><div><code>{{ $role->name }}</code> · {{ $role->is_system ? 'System role' : 'Custom role' }}</div></div>
            <div class="col s4 right-align">@if($canManage && !$role->is_system)<form method="POST" action="{{ route('web.acl.global.roles.destroy', $role->id) }}" onsubmit="return confirm('Hapus global role ini?')">@csrf @method('DELETE')<button class="btn-small red">Hapus</button></form>@endif</div>
        </div>
        <h6>Permissions</h6>
        @forelse($role->permissions as $permission)<span class="chip">{{ $permission->name }}</span>@empty<span class="grey-text">Belum ada permission.</span>@endforelse
        @if($canManage && !$role->is_system)
        <details class="q-my-md">
            <summary class="blue-text" style="cursor:pointer">Edit role & permissions</summary>
            <form method="POST" action="{{ route('web.acl.global.roles.update', $role->id) }}" class="section">@csrf @method('PATCH')<input type="hidden" name="permissions_present" value="1">
                <div class="input-field"><input name="label" value="{{ $role->label }}" required><label class="active">Nama role</label></div>
                <div class="row">@foreach($permissions as $permission)<div class="col s12 m6 l4"><p><label><input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked($role->permissions->contains('name', $permission->name))><span>{{ $permission->name }}</span></label></p></div>@endforeach</div>
                <button class="btn">Simpan Perubahan</button>
            </form>
        </details>
        @endif
        <h6>Pengguna</h6>
        @forelse($role->globalUsers as $user)
            <div class="row valign-wrapper" style="margin-bottom:0">
                <div class="col s8">{{ $user->name }} <small class="grey-text">{{ $user->email }}</small></div>
                <div class="col s4 right-align">@if($canManage)<form method="POST" action="{{ route('web.acl.global.assignments.destroy', [$user->id, $role->id]) }}" onsubmit="return confirm('Cabut role dari pengguna ini?')">@csrf @method('DELETE')<button class="btn-flat red-text">Cabut</button></form>@endif</div>
            </div>
        @empty
            <span class="grey-text">Belum ada pengguna dengan role ini.</span>
        @endforelse
    </div>
</div>
@endforeach
@endsection
