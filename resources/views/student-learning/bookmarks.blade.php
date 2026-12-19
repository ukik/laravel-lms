@extends('layouts.app')
@section('title', 'Bookmark Saya')
@section('content')
<div class="row valign-wrapper">
    <div class="col s8"><h4 class="page-title">Bookmark Saya</h4><p class="grey-text">Kursus dan materi yang Anda simpan untuk dipelajari nanti.</p></div>
</div>
<div class="row">
@forelse($bookmarks as $bookmark)
    <div class="col s12 m6 l4">
        <div class="card">
            <div class="card-content">
                @if($bookmark->course)
                    <span class="new badge blue" data-badge-caption="Kursus"></span>
                    <span class="card-title">{{ $bookmark->course->title }}</span>
                    <p>{{ \Illuminate\Support\Str::limit($bookmark->course->description, 120) }}</p>
                @elseif($bookmark->lesson)
                    <span class="new badge teal" data-badge-caption="Materi"></span>
                    <span class="card-title">{{ $bookmark->lesson->title }}</span>
                    <p class="grey-text">{{ $bookmark->lesson->course?->title }}</p>
                @endif
            </div>
            <div class="card-action">
                @if($bookmark->course)
                    <a href="{{ route('web.student-learning.catalog') }}">Lihat katalog</a>
                    <form class="inline-form" method="POST" action="{{ route('web.student-learning.bookmarks.course.destroy', $bookmark->course_id) }}">@csrf @method('DELETE')<button class="btn-flat red-text" type="submit">Hapus</button></form>
                @elseif($bookmark->lesson)
                    @if($bookmark->lesson->course)
                        <a href="{{ route('web.student-learning.show', $bookmark->lesson->course_id) }}">Buka kursus</a>
                    @endif
                    <form class="inline-form" method="POST" action="{{ route('web.student-learning.bookmarks.lesson.destroy', [$bookmark->lesson->course_id, $bookmark->lesson_id]) }}">@csrf @method('DELETE')<button class="btn-flat red-text" type="submit">Hapus</button></form>
                @endif
            </div>
        </div>
    </div>
@empty
    <div class="col s12"><div class="card-panel">Belum ada kursus atau materi yang disimpan.</div><a href="{{ route('web.student-learning.catalog') }}" class="btn">Jelajahi kursus</a></div>
@endforelse
</div>
{{ $bookmarks->links('vendor.pagination.materialize') }}
@endsection
