@extends('layouts.app')

@section('title', 'Tahun Ajaran')

@section('content')
<div class="row valign-wrapper">
    <div class="col s12 m8"><h4 class="page-title">Tahun Ajaran</h4><p class="grey-text">Kelola periode akademik dan semester organisasi.</p></div>
    @if (!auth()->user()->hasOrganizationRole(request()->attributes->get('activeOrganization')->id, ['TEACHER', 'STUDENT', 'PARENT']))
    <div class="col s12 m4 right-align"><a href="#year-create" class="btn waves-effect waves-light modal-trigger"><i class="material-icons left">add</i>Tambah Tahun Ajaran</a></div>
    @endif
</div>

<div class="row">
@forelse ($years as $year)
    <div class="col s12">
        <div class="card">
            <div class="card-content">
                <div class="row" style="margin-bottom:0">
                    <div class="col s12 m8">
                        <span class="card-title">{{ $year->name }} @if($year->is_current)<span class="new badge blue" data-badge-caption="Aktif saat ini"></span>@endif</span>
                        <p>{{ $year->start_date->format('d M Y') }} – {{ $year->end_date->format('d M Y') }}</p>
                        <p class="grey-text">Status: {{ $year->status }}</p>
                    </div>
                    @if (!auth()->user()->hasOrganizationRole(request()->attributes->get('activeOrganization')->id, ['TEACHER', 'STUDENT', 'PARENT']))
                    <div class="col s12 m4 right-align">
                        <a href="#year-edit-{{ $year->id }}" class="btn-flat blue-text modal-trigger">Edit</a>
                        <form method="POST" action="{{ route('web.academic-years.destroy', $year->id) }}" class="inline-form" onsubmit="return confirm('Hapus tahun ajaran ini?')">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus</button></form>
                    </div>
                    @endif
                </div>
                <div class="divider"></div>
                <h6>Semester / Term</h6>
                @forelse($year->terms as $term)
                    <div class="row term-row valign-wrapper">
                        <div class="col s12 m8">
                            <strong>{{ $term->sequence }}. {{ $term->name }}</strong>
                            <div class="grey-text text-small">{{ $term->start_date->format('d M Y') }} – {{ $term->end_date->format('d M Y') }} · {{ $term->status }}</div>
                        </div>
                        @if (!auth()->user()->hasOrganizationRole(request()->attributes->get('activeOrganization')->id, ['TEACHER', 'STUDENT', 'PARENT']))
                        <div class="col s12 m4 right-align">
                            <a href="#term-edit-{{ $term->id }}" class="btn-flat blue-text modal-trigger">Edit</a>
                            <form method="POST" action="{{ route('web.academic-terms.destroy', $term->id) }}" class="inline-form" onsubmit="return confirm('Hapus semester ini?')">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus</button></form>
                        </div>
                        @endif
                    </div>
                    @if (!auth()->user()->hasOrganizationRole(request()->attributes->get('activeOrganization')->id, ['TEACHER', 'STUDENT', 'PARENT']))
                    <div id="term-edit-{{ $term->id }}" class="modal"><form method="POST" action="{{ route('web.academic-terms.update', $term->id) }}">@csrf @method('PATCH')<div class="modal-content"><h5>Edit Semester</h5>
                        <div class="input-field"><input name="name" value="{{ $term->name }}" required><label class="active">Nama</label></div>
                        <div class="input-field"><input type="number" name="sequence" min="1" value="{{ $term->sequence }}" required><label class="active">Urutan</label></div>
                        <div class="input-field"><input type="date" name="start_date" value="{{ $term->start_date->toDateString() }}" required><label class="active">Tanggal Mulai</label></div>
                        <div class="input-field"><input type="date" name="end_date" value="{{ $term->end_date->toDateString() }}" required><label class="active">Tanggal Selesai</label></div>
                        <div class="input-field"><select name="status"><option value="DRAFT" @selected($term->status === 'DRAFT')>DRAFT</option><option value="ACTIVE" @selected($term->status === 'ACTIVE')>ACTIVE</option><option value="COMPLETED" @selected($term->status === 'COMPLETED')>COMPLETED</option></select><label>Status</label></div>
                    </div><div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div></form></div>
                    @endif
                @empty
                    <p class="grey-text">Belum ada semester.</p>
                @endforelse
                @if (!auth()->user()->hasOrganizationRole(request()->attributes->get('activeOrganization')->id, ['TEACHER', 'STUDENT', 'PARENT']))
                <a href="#term-create-{{ $year->id }}" class="btn-small blue-grey modal-trigger"><i class="material-icons left">add</i>Tambah Semester</a>
                <div id="term-create-{{ $year->id }}" class="modal"><form method="POST" action="{{ route('web.academic-years.terms.store', $year->id) }}">@csrf<div class="modal-content"><h5>Tambah Semester · {{ $year->name }}</h5>
                    <div class="input-field"><input name="name" required><label>Nama Semester</label></div>
                    <div class="input-field"><input type="number" name="sequence" min="1" required><label>Urutan</label></div>
                    <div class="input-field"><input type="date" name="start_date" min="{{ $year->start_date->toDateString() }}" max="{{ $year->end_date->toDateString() }}" required><label>Tanggal Mulai</label></div>
                    <div class="input-field"><input type="date" name="end_date" min="{{ $year->start_date->toDateString() }}" max="{{ $year->end_date->toDateString() }}" required><label>Tanggal Selesai</label></div>
                    <div class="input-field"><select name="status"><option value="DRAFT">DRAFT</option><option value="ACTIVE">ACTIVE</option><option value="COMPLETED">COMPLETED</option></select><label>Status</label></div>
                </div><div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div></form></div>
                @endif
            </div>
        </div>
    </div>
    @if (!auth()->user()->hasOrganizationRole(request()->attributes->get('activeOrganization')->id, ['TEACHER', 'STUDENT', 'PARENT']))
    <div id="year-edit-{{ $year->id }}" class="modal"><form method="POST" action="{{ route('web.academic-years.update', $year->id) }}">@csrf @method('PATCH')<div class="modal-content"><h5>Edit Tahun Ajaran</h5>
        <div class="input-field"><input name="name" value="{{ $year->name }}" required><label class="active">Nama</label></div>
        <div class="input-field"><input type="date" name="start_date" value="{{ $year->start_date->toDateString() }}" required><label class="active">Tanggal Mulai</label></div>
        <div class="input-field"><input type="date" name="end_date" value="{{ $year->end_date->toDateString() }}" required><label class="active">Tanggal Selesai</label></div>
        <div class="input-field"><select name="status"><option value="DRAFT" @selected($year->status === 'DRAFT')>DRAFT</option><option value="ACTIVE" @selected($year->status === 'ACTIVE')>ACTIVE</option><option value="COMPLETED" @selected($year->status === 'COMPLETED')>COMPLETED</option></select><label>Status</label></div>
        <input type="hidden" name="is_current" value="0"><p><label><input type="checkbox" name="is_current" value="1" @checked($year->is_current)><span>Jadikan tahun ajaran aktif</span></label></p>
    </div><div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div></form></div>
    @endif
@empty
    <div class="col s12"><div class="card-panel center grey-text">Belum ada tahun ajaran.</div></div>
@endforelse
</div>
{{ $years->links('vendor.pagination.materialize') }}

@if (!auth()->user()->hasOrganizationRole(request()->attributes->get('activeOrganization')->id, ['TEACHER', 'STUDENT', 'PARENT']))
<div id="year-create" class="modal"><form method="POST" action="{{ route('web.academic-years.store') }}">@csrf<div class="modal-content"><h5>Tambah Tahun Ajaran</h5>
    <div class="input-field"><input name="name" placeholder="2026/2027" required><label>Nama</label></div>
    <div class="input-field"><input type="date" name="start_date" required><label>Tanggal Mulai</label></div>
    <div class="input-field"><input type="date" name="end_date" required><label>Tanggal Selesai</label></div>
    <div class="input-field"><select name="status"><option value="DRAFT">DRAFT</option><option value="ACTIVE">ACTIVE</option><option value="COMPLETED">COMPLETED</option></select><label>Status</label></div>
    <p><label><input type="checkbox" name="is_current" value="1"><span>Jadikan tahun ajaran aktif</span></label></p>
</div><div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div></form></div>
@endif
@endsection
