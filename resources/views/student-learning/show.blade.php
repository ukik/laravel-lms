@extends('layouts.app')
@section('title', $enrollment->course->title)
@section('content')
@php($oldLessonProgress = old('_lesson_progress'))
<h4 class="page-title">{{ $enrollment->course->title }}</h4>
<p><a href="{{ route('web.student-learning.discussions', $enrollment->course_id) }}" class="btn waves-effect waves-light"><i class="material-icons left">forum</i>Diskusi & Tanya Jawab</a></p>
<p class="grey-text">{{ $enrollment->status }} · Terdaftar {{ optional($enrollment->enrolled_at)->format('d M Y') }}</p>
<div class="card"><div class="card-content">
<h5>Materi Pembelajaran</h5>
@forelse($lessons as $lesson)
@php($item = $progress->get($lesson->id))
<div class="term-row">
<strong>{{ $lesson->position }}. {{ $lesson->title }}</strong>
<div class="row" style="margin:6px 0">
    <div class="col s12">
        <span class="grey-text"><i class="material-icons tiny">thumb_up</i> {{ $lesson->reactions_count }} suka</span>
        @if($lesson->reacted_by_me)
            <form class="inline-form" method="POST" action="{{ route('web.student-learning.reactions.destroy', ['type' => 'lessons', 'id' => $lesson->id]) }}">@csrf @method('DELETE')<button class="btn-flat blue-text text-darken-2" type="submit">Disukai</button></form>
        @else
            <form class="inline-form" method="POST" action="{{ route('web.student-learning.reactions.store', ['type' => 'lessons', 'id' => $lesson->id]) }}">@csrf<button class="btn-flat" type="submit"><i class="material-icons left">thumb_up_off_alt</i>Suka</button></form>
        @endif
    </div>
</div>
@if(in_array($lesson->id, $bookmarkIds))
<form class="inline-form" method="POST" action="{{ route('web.student-learning.bookmarks.lesson.destroy', [$enrollment->course_id, $lesson->id]) }}">@csrf @method('DELETE')<button class="btn-flat amber-text text-darken-3" type="submit"><i class="material-icons left">bookmark</i>Disimpan</button></form>
@else
<form class="inline-form" method="POST" action="{{ route('web.student-learning.bookmarks.lesson.store', [$enrollment->course_id, $lesson->id]) }}">@csrf<button class="btn-flat" type="submit"><i class="material-icons left">bookmark_border</i>Bookmark materi</button></form>
@endif
@if($item?->completed_at)<span class="new badge green" data-badge-caption="">Selesai</span>@else<span class="new badge grey" data-badge-caption="">Belum selesai</span>@endif
@if($lesson->content)<p>{{ is_array($lesson->content) ? json_encode($lesson->content, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) : $lesson->content }}</p>@endif
@if($lesson->videoAsset)
<p><a class="btn-small" href="{{ route('web.course-assets.video.playback', [$enrollment->course_id, $lesson->id]) }}"><i class="material-icons left">play_arrow</i>Putar video</a></p>
@endif
@if($lesson->attachments->isNotEmpty())
<p><strong>Lampiran materi</strong></p>
<ul class="browser-default">@foreach($lesson->attachments as $attachment)<li><a href="{{ route('web.course-assets.attachments.download', $attachment->id) }}">{{ $attachment->original_name }}</a> ({{ number_format($attachment->size / 1024, 1) }} KB)</li>@endforeach</ul>
@endif
@if($enrollment->status === 'ACTIVE')
<form method="POST" action="{{ route('web.student-learning.progress', [$enrollment->course_id, $lesson->id]) }}" class="row" style="margin-top:12px">@csrf @method('PUT')<input type="hidden" name="_lesson_progress" value="{{ $lesson->id }}">
<div class="input-field col s12 m4"><input type="number" min="0" name="last_position_seconds" value="{{ $oldLessonProgress == $lesson->id ? old('last_position_seconds', $item?->last_position_seconds ?? 0) : ($item?->last_position_seconds ?? 0) }}"><label class="active">Posisi video (detik)</label></div>
<div class="col s12 m4" style="padding-top:20px"><label><input type="checkbox" name="completed" value="1" {{ ($oldLessonProgress == $lesson->id ? old('completed') == 1 : (bool) $item?->completed_at) ? 'checked' : '' }}><span>Tandai selesai</span></label></div>
<div class="col s12 m4" style="padding-top:12px"><button class="btn-small">Simpan progres</button></div>
</form>
@endif
</div>
@empty<p>Belum ada materi yang dipublikasikan.</p>@endforelse
</div></div>
@if($enrollment->status === 'COMPLETED')
<form method="POST" action="{{ route('web.certificates.issue', $enrollment->course_id) }}" class="inline-form">@csrf<button class="btn">Terbitkan sertifikat</button></form>
<a href="{{ route('web.certificates.index') }}" class="btn-flat">Sertifikat saya</a>
@endif
<a href="{{ route('web.student-learning.courses') }}" class="btn-flat">Kembali ke kursus saya</a>
@endsection
