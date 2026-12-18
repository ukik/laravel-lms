@extends('layouts.app')
@section('title', 'Edit Kursus')
@section('content')
<div class="row"><div class="col s12 l9"><div class="card"><div class="card-content">
<h4 class="page-title">Edit Kursus</h4>
@php($isManager = auth()->user()->hasOrganizationRole($course->organization_id, ['OWNER', 'ADMIN']))
<form method="POST" action="{{ route('web.courses.update', $course->id) }}">@csrf @method('PATCH')
<div class="input-field"><input name="title" value="{{ old('title', $course->title) }}" required><label class="active">Judul Kursus</label></div>
<div class="input-field"><input name="slug" value="{{ old('slug', $course->slug) }}" required><label class="active">Slug</label></div>
<div class="input-field"><select name="teacher_assignment_id" @if($course->teacher_assignment_id) required @endif>@if(!$course->teacher_assignment_id)<option value="">Tanpa penugasan</option>@endif @foreach($assignments as $assignment)<option value="{{ $assignment->id }}" @selected(old('teacher_assignment_id', $course->teacher_assignment_id) == $assignment->id)>{{ $assignment->teacher?->name }} · {{ $assignment->subject?->name }} · {{ $assignment->classroom?->name }} · {{ $assignment->academicYear?->name }}{{ $assignment->academicTerm ? ' / '.$assignment->academicTerm->name : '' }}</option>@endforeach</select><label>Penugasan Guru</label></div>
<div class="input-field"><textarea name="description" class="materialize-textarea">{{ old('description', $course->description) }}</textarea><label class="active">Deskripsi</label></div>
<div class="row">
<div class="input-field col s12 m6"><select name="visibility"><option value="PRIVATE" @selected(old('visibility', $course->visibility) === 'PRIVATE')>Private</option><option value="PUBLIC" @selected(old('visibility', $course->visibility) === 'PUBLIC')>Public</option></select><label>Visibilitas</label></div>
<div class="input-field col s12 m6"><select name="status"><option value="DRAFT" @selected(old('status', $course->status) === 'DRAFT')>Draft</option><option value="PUBLISHED" @selected(old('status', $course->status) === 'PUBLISHED')>Published</option><option value="ARCHIVED" @selected(old('status', $course->status) === 'ARCHIVED')>Archived</option></select><label>Status</label></div>
</div>
@if($isManager)
<div class="row"><div class="input-field col s12 m6"><input name="price" type="number" min="0" step="0.01" value="{{ old('price', $course->price) }}"><label class="active">Harga</label></div><div class="input-field col s12 m6"><input name="currency" maxlength="3" value="{{ old('currency', $course->currency) }}"><label class="active">Mata Uang</label></div></div>
@endif
<button class="btn">Simpan Perubahan</button> <a href="{{ route('web.courses.show', $course->id) }}" class="btn-flat">Batal</a>
</form>
</div></div></div></div>
@endsection
