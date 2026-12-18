@extends('layouts.app')
@section('title', $course->title)
@php
    $organizationId = request()->attributes->get('activeOrganization')->id;
    $canManageLessons = auth()->user()->hasOrganizationPermission($organizationId, 'lesson.manage');
@endphp
@section('content')
<p><a href="{{ route('web.courses.index') }}"><i class="material-icons tiny">arrow_back</i> Kembali ke Kursus</a></p>
<div class="row valign-wrapper"><div class="col s12 m8"><h4 class="page-title">{{ $course->title }}</h4><p class="grey-text">{{ $course->slug }} · {{ $course->status }} · {{ $course->visibility }}</p></div>
@if(auth()->user()->hasOrganizationPermission($organizationId, 'course.manage'))
<div class="col s12 m4 right-align"><form method="POST" action="{{ route('web.courses.destroy', $course) }}" onsubmit="return confirm('Hapus kursus ini?')">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus Kursus</button></form></div>
@endif</div>
<div class="row">
    @if(auth()->user()->hasOrganizationPermission($organizationId, 'assessment.view'))<div class="col s12 m6"><a class="btn blue darken-1" href="{{ route('web.assessments.index', $course->id) }}">Assessments</a></div>@endif
    @if(auth()->user()->hasOrganizationPermission($organizationId, 'assignment.view'))<div class="col s12 m6"><a class="btn teal darken-1" href="{{ route('web.assignments.index', $course->id) }}">Assignments</a></div>@endif
</div>
<div class="card"><div class="card-content"><span class="card-title">Deskripsi</span><p style="white-space:pre-line">{{ $course->description ?: 'Belum ada deskripsi.' }}</p><div class="divider" style="margin:18px 0"></div><div class="row"><div class="col s6">Harga: {{ $course->currency }} {{ number_format((float) $course->price, 2) }}</div><div class="col s6">Jumlah Materi: {{ $course->lessons_count }}</div></div></div></div>
<div class="card"><div class="card-content">
    <div class="row valign-wrapper"><div class="col s8"><span class="card-title">Materi Pembelajaran</span></div>@if($canManageLessons)<div class="col s4 right-align"><a href="#lesson-create" class="btn modal-trigger"><i class="material-icons left">add</i>Tambah</a></div>@endif</div>
    @forelse($course->lessons as $lesson)
        <div class="divider"></div><div class="row valign-wrapper" style="margin:8px 0">
            <div class="col s8"><strong>{{ $lesson->position }}. {{ $lesson->title }}</strong><br><span class="grey-text text-small">{{ $lesson->type }} · {{ $lesson->status }} · {{ $lesson->duration_seconds ?? 0 }} detik @if($lesson->is_preview) · Preview @endif</span></div>
            @if($canManageLessons)<div class="col s4 right-align"><a href="#lesson-edit-{{ $lesson->id }}" class="btn-flat blue-text modal-trigger">Edit</a><form method="POST" action="{{ route('web.lessons.destroy', [$course->id, $lesson->id]) }}" class="inline-form" onsubmit="return confirm('Hapus materi ini?')">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus</button></form></div>@endif
        </div>
    @empty<p class="grey-text">Belum ada materi.</p>@endforelse
</div></div>

@if($canManageLessons)
<div id="lesson-create" class="modal"><form method="POST" action="{{ route('web.lessons.store', $course->id) }}">@csrf
    <div class="modal-content"><h5>Tambah Materi</h5>
        @include('courses._lesson_fields', ['lesson' => null])
    </div><div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div>
</form></div>
@foreach($course->lessons as $lesson)
<div id="lesson-edit-{{ $lesson->id }}" class="modal"><form method="POST" action="{{ route('web.lessons.update', [$course->id, $lesson->id]) }}">@csrf @method('PATCH')
    <div class="modal-content"><h5>Edit Materi</h5>
        @include('courses._lesson_fields', ['lesson' => $lesson])
    </div><div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div>
</form></div>
@endforeach
@endif
@endsection
