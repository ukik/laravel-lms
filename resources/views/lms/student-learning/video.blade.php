@extends('layouts.app')
@section('title', $lessonModel->title)
@section('content')
<p><a href="{{ route('web.student-learning.show', $model->id) }}">Kembali ke kursus</a></p>
<h4 class="page-title">{{ $lessonModel->title }}</h4>
<div class="card"><div class="card-content">
<video controls controlsList="nodownload" playsinline style="width:100%;max-height:70vh;background:#111" src="{{ $url }}"></video>
<p class="grey-text text-small">Tautan pemutaran berlaku selama 30 menit. Akses diperiksa kembali oleh server.</p>
</div></div>
@endsection
