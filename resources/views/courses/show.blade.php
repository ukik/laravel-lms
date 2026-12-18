@extends('layouts.app')
@section('title', $course->title)
@section('content')
<p><a href="{{ route('web.courses.index') }}"><i class="material-icons tiny">arrow_back</i> Kembali ke Kursus</a></p>
<h4 class="page-title">{{ $course->title }}</h4><p class="grey-text">{{ $course->slug }} · {{ $course->status }} · {{ $course->visibility }}</p>
<div class="card"><div class="card-content"><span class="card-title">Deskripsi</span><p style="white-space:pre-line">{{ $course->description ?: 'Belum ada deskripsi.' }}</p><div class="divider" style="margin:18px 0"></div><div class="row"><div class="col s6">Harga: {{ $course->currency }} {{ number_format((float) $course->price, 2) }}</div><div class="col s6">Jumlah Materi: {{ $course->lessons_count }}</div></div></div></div>
<div class="card"><div class="card-content"><span class="card-title">Materi Pembelajaran</span>
    @forelse($course->lessons as $lesson)<div class="divider"></div><p><strong>{{ $lesson->title }}</strong><br><span class="grey-text text-small">{{ $lesson->type }} · {{ $lesson->status }}</span></p>@empty<p class="grey-text">Belum ada materi.</p>@endforelse
</div></div>
@endsection