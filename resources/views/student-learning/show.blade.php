@extends('layouts.app')
@section('title', $enrollment->course->title)
@section('content')
<h4 class="page-title">{{ $enrollment->course->title }}</h4>
<p class="grey-text">{{ $enrollment->status }} · Terdaftar {{ optional($enrollment->enrolled_at)->format('d M Y') }}</p>
<div class="card"><div class="card-content">
<h5>Materi Pembelajaran</h5>
@forelse($lessons as $lesson)
@php($item = $progress->get($lesson->id))
<div class="term-row">
<strong>{{ $lesson->position }}. {{ $lesson->title }}</strong>
@if($item?->completed_at)<span class="new badge green" data-badge-caption="">Selesai</span>@else<span class="new badge grey" data-badge-caption="">Belum selesai</span>@endif
@if($lesson->content)<p>{{ $lesson->content }}</p>@endif
@if($enrollment->status === 'ACTIVE')
<form method="POST" action="{{ route('web.student-learning.progress', [$enrollment->course_id, $lesson->id]) }}" class="row" style="margin-top:12px">@csrf @method('PUT')
<div class="input-field col s12 m4"><input type="number" min="0" name="last_position_seconds" value="{{ $item?->last_position_seconds ?? 0 }}"><label class="active">Posisi video (detik)</label></div>
<div class="col s12 m4" style="padding-top:20px"><label><input type="checkbox" name="completed" value="1" {{ $item?->completed_at ? 'checked' : '' }}><span>Tandai selesai</span></label></div>
<div class="col s12 m4" style="padding-top:12px"><button class="btn-small">Simpan progres</button></div>
</form>
@endif
</div>
@empty<p>Belum ada materi yang dipublikasikan.</p>@endforelse
</div></div>
<a href="{{ route('web.student-learning.courses') }}" class="btn-flat">Kembali ke kursus saya</a>
@endsection
