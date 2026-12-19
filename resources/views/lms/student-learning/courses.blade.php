@extends('layouts.app')
@section('title', 'Kursus Saya')
@section('content')
<h4 class="page-title">Kursus Saya</h4>
<div class="row">
@forelse($enrollments as $enrollment)
<div class="col s12 m6 l4"><div class="card"><div class="card-content">
<span class="card-title">{{ $enrollment->course->title }}</span>
<p>{{ $enrollment->course->lessons_count }} lesson</p>
<p><span class="new badge {{ $enrollment->status === 'COMPLETED' ? 'green' : 'blue' }}" data-badge-caption="">{{ $enrollment->status }}</span></p>
</div><div class="card-action"><a href="{{ route('web.student-learning.show', $enrollment->course_id) }}">Buka pembelajaran</a></div></div></div>
@empty<div class="col s12"><div class="card-panel">Anda belum terdaftar pada kursus. <a href="{{ route('web.student-learning.catalog') }}">Lihat katalog kursus</a>.</div></div>@endforelse
</div>
{{ $enrollments->links('vendor.pagination.materialize') }}
@endsection
