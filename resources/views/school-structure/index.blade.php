@extends('layouts.app')

@php
    $labels = ['departments' => 'Departemen', 'grade-levels' => 'Tingkat Kelas', 'classrooms' => 'Ruang Kelas', 'subjects' => 'Mata Pelajaran'];
    $canManage = auth()->user()->hasOrganizationPermission(request()->attributes->get('activeOrganization')->id, 'school_structure.manage')
        && !auth()->user()->hasOrganizationRole(request()->attributes->get('activeOrganization')->id, ['TEACHER']);
@endphp

@section('title', $labels[$resource] ?? 'Struktur Sekolah')

@section('content')
@php($oldStructureModal = old('_modal'))
<div class="row valign-wrapper">
    <div class="col s12 m8"><h4 class="page-title">{{ $labels[$resource] }}</h4><p class="grey-text">Kelola master data {{ strtolower($labels[$resource]) }} organisasi.</p></div>
    @if($canManage)<div class="col s12 m4 right-align"><a href="#record-create" class="btn modal-trigger"><i class="material-icons left">add</i>Tambah Data</a></div>@endif
</div>

<div class="card"><div class="card-content">
    <table class="highlight responsive-table js-datatable">
        <thead><tr><th>Nama</th><th>Kode</th>
            @if($resource === 'grade-levels')<th>Urutan</th>@endif
            @if($resource === 'classrooms')<th>Tingkat</th><th>Kapasitas</th>@endif
            @if($resource === 'subjects')<th>Departemen</th>@endif
            <th>Status</th>@if($canManage)<th class="right-align">Aksi</th>@endif
        </tr></thead>
        <tbody>
        @forelse($records as $record)
            <tr>
                <td><strong>{{ $record->name }}</strong>@if($record->description)<div class="grey-text text-small">{{ ($oldStructureModal === 'record-edit-'.$record->id ? old('description', $record->description) : $record->description) }}</div>@endif</td>
                <td>{{ $record->code }}</td>
                @if($resource === 'grade-levels')<td>{{ $record->sequence }}</td>@endif
                @if($resource === 'classrooms')<td>{{ $record->gradeLevel?->name }}</td><td>{{ $record->capacity ?? '—' }}</td>@endif
                @if($resource === 'subjects')<td>{{ $record->department?->name ?? '—' }}</td>@endif
                <td>{{ $record->status }}</td>
                @if($canManage)
                <td class="right-align">
                    <a href="#record-edit-{{ $record->id }}" class="btn-flat blue-text modal-trigger">Edit</a>
                    <form method="POST" action="{{ route('web.school-structure.destroy', [$resource, $record->id]) }}" class="inline-form" onsubmit="return confirm('Hapus data ini?')">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus</button></form>
                </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="8" class="center grey-text">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="section">{{ $records->links() }}</div>
</div></div>

@if($canManage)
@foreach($records as $record)
<div id="record-edit-{{ $record->id }}" class="modal">
    <form method="POST" action="{{ route('web.school-structure.update', [$resource, $record->id]) }}">@csrf @method('PATCH')<input type="hidden" name="_modal" value="record-edit-{{ $record->id }}">
        <div class="modal-content"><h5>Edit {{ $labels[$resource] }}</h5>
            <div class="input-field"><input name="name" value="{{ ($oldStructureModal === 'record-edit-'.$record->id ? old('name', $record->name) : $record->name) }}" required><label class="active">Nama</label></div>
            <div class="input-field"><input name="code" value="{{ ($oldStructureModal === 'record-edit-'.$record->id ? old('code', $record->code) : $record->code) }}" required><label class="active">Kode</label></div>
            @if($resource === 'grade-levels')<div class="input-field"><input type="number" name="sequence" min="1" value="{{ ($oldStructureModal === 'record-edit-'.$record->id ? old('sequence', $record->sequence) : $record->sequence) }}" required><label class="active">Urutan</label></div>@endif
            @if($resource === 'classrooms')
                <div class="input-field"><select name="grade_level_id" class="js-searchable" required>@foreach($gradeLevels as $level)<option value="{{ $level->id }}" @selected(($oldStructureModal === 'record-edit-'.$record->id ? old('grade_level_id', $record->grade_level_id) : $record->grade_level_id) == $level->id)>{{ $level->name }}</option>@endforeach</select><label>Tingkat Kelas</label></div>
                <div class="input-field"><input type="number" name="capacity" min="1" value="{{ ($oldStructureModal === 'record-edit-'.$record->id ? old('capacity', $record->capacity) : $record->capacity) }}"><label class="active">Kapasitas</label></div>
            @endif
            @if($resource === 'subjects')<div class="input-field"><select name="department_id" class="js-searchable"><option value="">Tanpa Departemen</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(($oldStructureModal === 'record-edit-'.$record->id ? old('department_id', $record->department_id) : $record->department_id) == $department->id)>{{ $department->name }}</option>@endforeach</select><label>Departemen</label></div>@endif
            @if(in_array($resource, ['departments', 'subjects']))<div class="input-field"><textarea name="description" class="materialize-textarea">{{ $oldStructureModal === 'record-edit-'.$record->id ? old('description', $record->description) : $record->description }}</textarea><label class="active">Deskripsi</label></div>@endif
            <div class="input-field"><select name="status"><option value="ACTIVE" @selected(($oldStructureModal === 'record-edit-'.$record->id ? old('status', $record->status) : $record->status) === 'ACTIVE')>ACTIVE</option><option value="INACTIVE" @selected(($oldStructureModal === 'record-edit-'.$record->id ? old('status', $record->status) : $record->status) === 'INACTIVE')>INACTIVE</option></select><label>Status</label></div>
        </div>
        <div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div>
    </form>
</div>
@endforeach

<div id="record-create" class="modal">
    <form method="POST" action="{{ route('web.school-structure.store', $resource) }}">@csrf<input type="hidden" name="_modal" value="record-create">
        <div class="modal-content"><h5>Tambah {{ $labels[$resource] }}</h5>
            <div class="input-field"><input name="name" value="{{ ($oldStructureModal === 'record-create' ? old('name') : '') }}" required><label>Nama</label></div>
            <div class="input-field"><input name="code" value="{{ ($oldStructureModal === 'record-create' ? old('code') : '') }}" required><label>Kode</label></div>
            @if($resource === 'grade-levels')<div class="input-field"><input type="number" name="sequence" min="1" value="{{ ($oldStructureModal === 'record-create' ? old('sequence', $records->count()) : $records->count()) }}" required><label>Urutan</label></div>@endif
            @if($resource === 'classrooms')
                <div class="input-field"><select name="grade_level_id" class="js-searchable" required><option value="" disabled {{ ($oldStructureModal === 'record-create' ? old('grade_level_id') : '') ? '' : 'selected' }}>Pilih tingkat</option>@foreach($gradeLevels as $level)<option value="{{ $level->id }}" @selected(($oldStructureModal === 'record-create' ? old('grade_level_id') : null) == $level->id)>{{ $level->name }}</option>@endforeach</select><label>Tingkat Kelas</label></div>
                <div class="input-field"><input type="number" name="capacity" min="1" value="{{ ($oldStructureModal === 'record-create' ? old('capacity') : '') }}"><label>Kapasitas</label></div>
            @endif
            @if($resource === 'subjects')<div class="input-field"><select name="department_id" class="js-searchable"><option value="">Tanpa Departemen</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(($oldStructureModal === 'record-create' ? old('department_id') : '') == $department->id)>{{ $department->name }}</option>@endforeach</select><label>Departemen</label></div>@endif
            @if(in_array($resource, ['departments', 'subjects']))<div class="input-field"><textarea name="description" class="materialize-textarea">{{ ($oldStructureModal === 'record-create' ? old('description') : '') }}</textarea><label>Deskripsi</label></div>@endif
            <div class="input-field"><select name="status"><option value="ACTIVE" @selected(($oldStructureModal === 'record-create' ? old('status', 'ACTIVE') : 'ACTIVE') === 'ACTIVE')>ACTIVE</option><option value="INACTIVE" @selected(($oldStructureModal === 'record-create' ? old('status', 'ACTIVE') : 'ACTIVE') === 'INACTIVE')>INACTIVE</option></select><label>Status</label></div>
        </div>
        <div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div>
    </form>
</div>
@endif
@endsection
