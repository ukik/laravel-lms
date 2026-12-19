@extends('layouts.app')
@section('title', $course->title)
@php
    $organizationId = request()->attributes->get('activeOrganization')->id;
    $canManageLessons = auth()->user()->hasOrganizationPermission($organizationId, 'lesson.manage')
        && auth()->user()->hasOrganizationPermission($organizationId, 'course.manage');
    $canManageCourseAssets = auth()->user()->hasOrganizationPermission($organizationId, 'course.manage');
@endphp
@section('content')
@php($oldLessonVideoUpload = old('_lesson_video_upload'))
<p><a href="{{ route('web.courses.index') }}"><i class="material-icons tiny">arrow_back</i> Kembali ke Kursus</a></p>
<div class="row valign-wrapper"><div class="col s12 m8"><h4 class="page-title">{{ $course->title }}</h4><p class="grey-text">{{ $course->slug }} · {{ $course->status }} · {{ $course->visibility }}</p></div>
@if(auth()->user()->hasOrganizationPermission($organizationId, 'course.manage'))
<div class="col s12 m4 right-align"><a href="{{ route('web.courses.edit', $course->id) }}" class="btn-flat blue-text">Edit Kursus</a><form method="POST" action="{{ route('web.courses.destroy', $course) }}" onsubmit="return confirm('Hapus kursus ini?')">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus Kursus</button></form></div>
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
        <div class="row" style="margin:0 0 14px">
            <div class="col s12">
                <strong class="text-small">Lampiran:</strong>
                @if($lesson->videoAsset)<a class="btn-flat blue-text" href="{{ route('web.course-assets.video.playback', [$course->id, $lesson->id]) }}">Preview video</a>@endif
                @forelse($lesson->attachments as $attachment)
                    <a href="{{ route('web.course-assets.attachments.download', $attachment->id) }}">{{ $attachment->original_name }}</a>
                    @if($canManageCourseAssets)
                    <form method="POST" action="{{ route('web.course-assets.attachments.destroy', $attachment->id) }}" class="inline-form">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus</button></form>
                    @endif
                    @if(!$loop->last) · @endif
                @empty<span class="grey-text">Belum ada lampiran.</span>@endforelse
            </div>
        </div>
        @if($canManageLessons)
        <form method="POST" enctype="multipart/form-data" action="{{ route('web.course-assets.lessons.attachments.store', [$course->id, $lesson->id]) }}" class="row">@csrf
            <div class="file-field input-field col s12 m7"><div class="btn-small"><span>Lampiran</span><input type="file" name="file" required></div><div class="file-path-wrapper"><input class="file-path" type="text" placeholder="PDF, Office, gambar, ZIP (maks. 10 MB)"></div></div>
            <div class="col s12 m5" style="padding-top:18px"><button class="btn-small">Upload lampiran</button></div>
        </form>
        @if($lesson->videoAsset)
        <form method="POST" action="{{ route('web.course-assets.video.destroy', [$course->id, $lesson->id]) }}" class="inline-form" onsubmit="return confirm('Hapus file video materi ini?')">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus video tersimpan</button></form>
        @endif
        <form method="POST" enctype="multipart/form-data" action="{{ route('web.course-assets.video.upload', [$course->id, $lesson->id]) }}" class="row">@csrf<input type="hidden" name="_lesson_video_upload" value="{{ $lesson->id }}">
            <div class="file-field input-field col s12 m7"><div class="btn-small"><span>Video</span><input type="file" name="video" accept="video/mp4,video/webm" required></div><div class="file-path-wrapper"><input class="file-path" type="text" placeholder="MP4 / WebM (maks. 1 GB)"></div></div>
            <div class="input-field col s12 m3"><input type="number" min="0" name="duration_seconds" value="{{ $oldLessonVideoUpload == $lesson->id ? old('duration_seconds', $lesson->duration_seconds) : $lesson->duration_seconds }}"><label class="active">Durasi (detik)</label></div>
            <div class="col s12 m2" style="padding-top:18px"><button class="btn-small">Upload video</button></div>
        </form>
        @endif
    @empty<p class="grey-text">Belum ada materi.</p>@endforelse
</div></div>

@if($canManageLessons)
<div id="lesson-create" class="modal"><form method="POST" action="{{ route('web.lessons.store', $course->id) }}">@csrf<input type="hidden" name="_modal" value="lesson-create">
    <div class="modal-content"><h5>Tambah Materi</h5>
        @include('lms.courses._lesson_fields', ['lesson' => null])
    </div><div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div>
</form></div>
@foreach($course->lessons as $lesson)
<div id="lesson-edit-{{ $lesson->id }}" class="modal"><form method="POST" action="{{ route('web.lessons.update', [$course->id, $lesson->id]) }}">@csrf @method('PATCH')<input type="hidden" name="_modal" value="lesson-edit-{{ $lesson->id }}">
    <div class="modal-content"><h5>Edit Materi</h5>
        @include('lms.courses._lesson_fields', ['lesson' => $lesson])
    </div><div class="modal-footer"><button class="btn">Simpan</button><a href="#!" class="modal-close btn-flat">Batal</a></div>
</form></div>
@endforeach
@endif
<div class="card" id="course-reviews">
    <div class="card-content">
        <span class="card-title">Rating & Review Siswa</span>
        <p class="amber-text text-darken-3"><i class="material-icons tiny">star</i> {{ $averageRating ?: "Belum ada rating" }} / 5 · {{ $reviewsCount }} review</p>
        @forelse($reviews as $review)
            <div class="divider"></div>
            <div style="padding:12px 0">
                <strong>{{ $review->user->name }}</strong>
                <span class="amber-text text-darken-3">{{ str_repeat("★", $review->rating) }}{{ str_repeat("☆", 5 - $review->rating) }}</span>
                <span class="grey-text text-small">{{ $review->created_at->format("d M Y") }}</span>
                <p style="white-space:pre-line">{{ $review->review }}</p>
                @if($review->teacher_response)
                    <div class="card-panel grey lighten-4"><strong>Tanggapan · {{ $review->responder?->name ?? "Pengajar" }}</strong><p style="white-space:pre-line">{{ $review->teacher_response }}</p></div>
                @elseif($canRespondToReviews)
                    <form method="POST" action="{{ route("web.courses.reviews.respond", [$course->id, $review->id]) }}">
                        @csrf @method("PUT")
                        <div class="input-field"><textarea name="teacher_response" class="materialize-textarea" required minlength="2" maxlength="3000"></textarea><label>Tanggapan pengajar</label></div>
                        <button class="btn-small" type="submit">Kirim Tanggapan</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="grey-text">Belum ada review siswa.</p>
        @endforelse
        {{ $reviews->links("vendor.pagination.materialize") }}
    </div>
</div>

@endsection
