@extends('layouts.app')
@section('title', 'Katalog Kursus')
@section('content')
<h4 class="page-title">Katalog Kursus</h4>
<p class="grey-text">Kursus publik yang tersedia di organisasi ini.</p>
<div class="row">
@forelse($courses as $course)
<div class="col s12 m6 l4"><div class="card"><div class="card-content">
<span class="card-title">{{ $course->title }}</span>
<p>{{ Str::limit($course->description, 140) }}</p>
<p class="text-small grey-text">{{ $course->lessons_count }} lesson · {{ (float)$course->price > 0 ? number_format($course->price, 0, ',', '.') . ' ' . $course->currency : 'Gratis' }}</p>
<p class="text-small amber-text text-darken-3"><i class="material-icons tiny">star</i> {{ $course->reviews_avg_rating ? number_format($course->reviews_avg_rating, 1) : 'Belum ada rating' }} · {{ $course->reviews_count }} review</p>
</div><div class="card-action">
@if($isStudent)
    @if(in_array($course->id, $bookmarkIds))
    <form class="inline-form" method="POST" action="{{ route('web.student-learning.bookmarks.course.destroy', $course->id) }}">@csrf @method('DELETE')<button class="btn-flat amber-text text-darken-3" type="submit"><i class="material-icons left">bookmark</i>Tersimpan</button></form>
    @else
    <form class="inline-form" method="POST" action="{{ route('web.student-learning.bookmarks.course.store', $course->id) }}">@csrf<button class="btn-flat" type="submit"><i class="material-icons left">bookmark_border</i>Bookmark</button></form>
    @endif
    @if(in_array($course->id, $enrolledIds))
    <a href="{{ route('web.student-learning.courses') }}">Sudah terdaftar</a>
    @elseif((float)$course->price > 0)
    <form method="POST" action="{{ route('web.billing.checkout') }}">@csrf<input type="hidden" name="type" value="COURSE_PURCHASE"><input type="hidden" name="course_id" value="{{ $course->id }}"><button class="btn-small">Beli kursus</button></form>
    @else
    <form method="POST" action="{{ route('web.student-learning.enroll', $course->id) }}">@csrf<button class="btn-small">Daftar kursus</button></form>
    @endif
@endif
</div></div></div>
@empty<div class="col s12"><div class="card-panel">Belum ada kursus publik.</div></div>@endforelse
</div>
{{ $courses->links('vendor.pagination.materialize') }}
@endsection
