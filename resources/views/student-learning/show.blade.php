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

<div class="card" id="course-reviews">
    <div class="card-content">
        <div class="row valign-wrapper">
            <div class="col s8"><span class="card-title">Rating & Review</span><p class="amber-text text-darken-3"><i class="material-icons tiny">star</i> {{ $averageRating ?: 'Belum ada rating' }} / 5 · {{ $reviewsCount }} review</p></div>
        </div>
        @if($canReview)
            <h6>{{ $ownReview ? 'Perbarui review Anda' : 'Bagikan pengalaman belajar' }}</h6>
            <form method="POST" action="{{ $ownReview ? route('web.student-learning.reviews.update', [$enrollment->course_id, $ownReview->id]) : route('web.student-learning.reviews.store', $enrollment->course_id) }}">
                @csrf
                @if($ownReview) @method('PATCH') @endif
                <div class="input-field">
                    <select name="rating" required>
                        @foreach([5 => '5 - Sangat baik', 4 => '4 - Baik', 3 => '3 - Cukup', 2 => '2 - Kurang', 1 => '1 - Sangat kurang'] as $value => $label)
                            <option value="{{ $value }}" {{ (string) old('rating', $ownReview?->rating ?? 5) === (string) $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <label>Rating kursus</label>
                </div>
                <div class="input-field"><textarea name="review" class="materialize-textarea" required minlength="5" maxlength="5000">{{ old('review', $ownReview?->review) }}</textarea><label class="active">Ulasan Anda</label></div>
                <button class="btn waves-effect waves-light" type="submit">{{ $ownReview ? 'Simpan Perubahan' : 'Kirim Review' }}</button>
            </form>
            @if($ownReview)
                <form method="POST" action="{{ route('web.student-learning.reviews.destroy', [$enrollment->course_id, $ownReview->id]) }}" class="inline-form" onsubmit="return confirm('Hapus review Anda?')">@csrf @method('DELETE')<button class="btn-flat red-text" type="submit">Hapus Review</button></form>
            @endif
        @elseif(!$ownReview)
            <p class="grey-text">Selesaikan minimal satu materi untuk memberikan rating dan review.</p>
        @endif
        <div class="divider" style="margin:20px 0"></div>
        @forelse($reviews as $review)
            <div style="padding:12px 0">
                <strong>{{ $review->user->name }}</strong>
                <span class="amber-text text-darken-3" style="margin-left:8px">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                <span class="grey-text text-small">{{ $review->created_at->format('d M Y') }}</span>
                <p style="white-space:pre-line">{{ $review->review }}</p>
                @if($review->teacher_response)
                    <div class="card-panel grey lighten-4" style="margin:8px 0">
                        <strong>Tanggapan pengajar · {{ $review->responder?->name ?? 'Pengajar' }}</strong>
                        <p style="white-space:pre-line;margin-bottom:0">{{ $review->teacher_response }}</p>
                    </div>
                @elseif($canRespond)
                    <form method="POST" action="{{ route('web.student-learning.reviews.respond', [$enrollment->course_id, $review->id]) }}">
                        @csrf @method('PUT')
                        <div class="input-field"><textarea name="teacher_response" class="materialize-textarea" required minlength="2" maxlength="3000"></textarea><label>Tanggapan pengajar</label></div>
                        <button class="btn-small" type="submit">Kirim Tanggapan</button>
                    </form>
                @endif
            </div>
            @if(!$loop->last)<div class="divider"></div>@endif
        @empty
            <p class="grey-text">Belum ada review untuk kursus ini.</p>
        @endforelse
        {{ $reviews->links('vendor.pagination.materialize') }}
    </div>
</div>

@endsection
