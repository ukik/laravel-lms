@extends('layouts.app')
@section('title', 'Diskusi Kursus')
@section('content')
<div class="row">
    <div class="col s12">
        <h4 class="page-title">Diskusi & Tanya Jawab</h4>
        <p class="grey-text">{{ $courseModel->title }}</p>
        <a href="{{ route('web.student-learning.show', $courseModel->id) }}" class="btn-flat"><i class="material-icons left">arrow_back</i>Kembali ke pembelajaran</a>
    </div>
</div>
@if(auth()->user()->hasOrganizationRole($courseModel->organization_id, ['STUDENT']))
<div class="card">
    <div class="card-content">
        <span class="card-title">Ajukan Pertanyaan</span>
        <form method="POST" action="{{ route('web.student-learning.discussions.store', $courseModel->id) }}">
            @csrf
            <div class="input-field">
                <select name="lesson_id">
                    <option value="">Diskusi umum kursus</option>
                    @foreach($lessons as $lesson)<option value="{{ $lesson->id }}" {{ old('lesson_id') == $lesson->id ? 'selected' : '' }}>{{ $lesson->title }}</option>@endforeach
                </select>
                <label>Materi terkait (opsional)</label>
            </div>
            <div class="input-field"><input name="title" id="discussion-title" maxlength="180" required value="{{ old('title') }}"><label for="discussion-title">Judul pertanyaan</label></div>
            <div class="input-field"><textarea name="body" id="discussion-body" class="materialize-textarea" maxlength="10000" required>{{ old('body') }}</textarea><label for="discussion-body">Jelaskan pertanyaan atau kendala Anda</label></div>
            <button class="btn waves-effect waves-light" type="submit">Kirim pertanyaan</button>
        </form>
    </div>
</div>
@endif
@forelse($discussions as $discussion)
<div class="card">
    <div class="card-content">
        <div class="row" style="margin-bottom:0">
            <div class="col s9"><span class="card-title">{{ $discussion->title }}</span></div>
            <div class="col s3 right-align">@if($discussion->status === 'OPEN')<span class="new badge green" data-badge-caption="Terbuka"></span>@else<span class="new badge grey" data-badge-caption="Ditutup"></span>@endif</div>
        </div>
        <p class="grey-text">Oleh {{ $discussion->user->name }} · {{ $discussion->created_at->format('d M Y H:i') }} @if($discussion->lesson) · Materi: {{ $discussion->lesson->title }} @endif</p>
        <p style="white-space:pre-line">{{ $discussion->body }}</p>
        <div class="divider" style="margin:16px 0"></div>
        <strong>Balasan ({{ $discussion->replies_count }})</strong>
        @foreach($discussion->replies as $reply)
            <div class="grey lighten-4" style="padding:12px;margin-top:10px;border-radius:6px">
                <strong>{{ $reply->user->name }}</strong><small class="grey-text"> · {{ $reply->created_at->format('d M Y H:i') }}</small>
                <p style="white-space:pre-line;margin-bottom:0">{{ $reply->body }}</p>
            </div>
        @endforeach
        @if($discussion->status === 'OPEN')
        <form method="POST" action="{{ route('web.student-learning.discussions.reply', [$courseModel->id, $discussion->id]) }}" style="margin-top:14px">
            @csrf
            <div class="input-field"><textarea name="body" class="materialize-textarea" maxlength="10000" required></textarea><label>Tambah balasan</label></div>
            <button class="btn-small" type="submit">Balas</button>
        </form>
        @endif
    </div>
</div>
@empty
<div class="card-panel">Belum ada diskusi. Jadilah yang pertama mengajukan pertanyaan.</div>
@endforelse
{{ $discussions->links('vendor.pagination.materialize') }}
@endsection
