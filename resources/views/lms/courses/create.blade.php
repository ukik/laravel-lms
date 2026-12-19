@extends('layouts.app')
@section('title', 'Buat Kursus')
@section('content')
<div class="row"><div class="col s12 l9"><div class="card"><div class="card-content">
    <h4 class="page-title">Buat Kursus</h4>
    <form method="POST" action="{{ route('web.courses.store') }}">@csrf
        <div class="input-field"><input name="title" value="{{ old('title') }}" required><label>Judul Kursus</label></div>
        <div class="input-field"><input name="slug" value="{{ old('slug') }}"><label>Slug (opsional)</label></div>
        <div class="input-field"><select name="teacher_assignment_id" class="js-searchable" @if(!$isManager) required @endif><option value="">Pilih penugasan guru</option>@foreach($assignments as $assignment)<option value="{{ $assignment->id }}" @selected(old('teacher_assignment_id') == $assignment->id)>{{ $assignment->teacher?->name }} · {{ $assignment->subject?->name }} · {{ $assignment->classroom?->name }} · {{ $assignment->academicYear?->name }}{{ $assignment->academicTerm ? ' / '.$assignment->academicTerm->name : '' }}</option>@endforeach</select><label>Penugasan Guru</label></div>
        <div class="input-field"><textarea name="description" class="materialize-textarea">{{ old('description') }}</textarea><label>Deskripsi</label></div>
        <div class="row"><div class="input-field col s12 m6"><select name="visibility"><option value="PRIVATE" @selected(old('visibility') !== 'PUBLIC')>Private</option><option value="PUBLIC" @selected(old('visibility') === 'PUBLIC')>Public</option></select><label>Visibilitas</label></div>
        <div class="input-field col s12 m6"><select name="status"><option value="DRAFT" @selected(old('status', 'DRAFT') === 'DRAFT')>Draft</option><option value="PUBLISHED" @selected(old('status') === 'PUBLISHED')>Published</option><option value="ARCHIVED" @selected(old('status') === 'ARCHIVED')>Archived</option></select><label>Status</label></div></div>
        @if($isManager)<div class="row"><div class="input-field col s12 m6"><input name="price" type="number" min="0" step="0.01" value="{{ old('price', 0) }}"><label>Harga</label></div><div class="input-field col s12 m6"><input name="currency" maxlength="3" value="{{ old('currency', 'IDR') }}"><label>Mata Uang</label></div></div>@endif
        <button class="btn">Simpan Kursus</button> <a href="{{ route('web.courses.index') }}" class="btn-flat">Batal</a>
    </form>
</div></div></div></div>
@endsection