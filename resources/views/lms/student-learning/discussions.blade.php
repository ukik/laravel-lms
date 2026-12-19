@extends('layouts.app')
@section('title', 'Diskusi Kursus')
@section('content')
<div class="row">
    <div class="col s12">
        <h4 class="page-title">Diskusi & Tanya Jawab</h4>
        <p class="grey-text">{{ $courseModel->title }}</p>
        <a href="{{ route('web.student-learning.show', $courseModel->id) }}" class="btn-flat"><i class="material-icons left">arrow_back</i>Kembali ke pembelajaran</a>
        @if($canModerate)
            <a href="{{ route('web.student-learning.discussions.reports.index', $courseModel->id) }}" class="btn-flat"><i class="material-icons left">flag</i>Laporan konten</a>
        @endif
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
            <div class="col s9"><span class="card-title">@if($discussion->is_pinned)<i class="material-icons tiny amber-text">push_pin</i> @endif{{ $discussion->title }}</span></div>
            <div class="col s3 right-align">@if($discussion->status === 'OPEN')<span class="new badge green" data-badge-caption="Terbuka"></span>@elseif($discussion->status === 'HIDDEN')<span class="new badge red" data-badge-caption="Disembunyikan"></span>@else<span class="new badge grey" data-badge-caption="Ditutup"></span>@endif</div>
        </div>
        <div class="grey-text">Oleh {{ $discussion->user->name }} · {{ $discussion->created_at->format('d M Y H:i') }} @if($discussion->lesson) · Materi: {{ $discussion->lesson->title }} @endif</div>
        <p style="white-space:pre-line">{{ $discussion->body }}</p>
        @if($discussion->user_id === auth()->id() && $discussion->status === 'OPEN')
            <details style="margin:10px 0">
                <summary class="blue-text text-darken-2">Edit pertanyaan</summary>
                <form method="POST" action="{{ route('web.student-learning.discussions.update', [$courseModel->id, $discussion->id]) }}">
                    @csrf @method('PATCH')
                    <div class="input-field"><input name="title" maxlength="180" required value="{{ $discussion->title }}"><label class="active">Judul pertanyaan</label></div>
                    <div class="input-field"><textarea name="body" class="materialize-textarea" maxlength="10000" required>{{ $discussion->body }}</textarea><label class="active">Isi pertanyaan</label></div>
                    <button class="btn-small" type="submit">Simpan perubahan</button>
                </form>
            </details>
        @endif
        @if(auth()->user()->hasOrganizationRole($courseModel->organization_id, ['STUDENT']) && $discussion->user_id !== auth()->id())
            <details style="margin:10px 0">
                <summary class="red-text text-darken-1">Laporkan pertanyaan</summary>
                <form method="POST" action="{{ route('web.student-learning.discussions.reports.store', [$courseModel->id, $discussion->id]) }}">
                    @csrf
                    <div class="input-field"><select name="reason" required><option value="" disabled selected>Pilih alasan</option><option value="SPAM">Spam</option><option value="HARASSMENT">Pelecehan/perundungan</option><option value="INAPPROPRIATE">Konten tidak pantas</option><option value="MISINFORMATION">Informasi menyesatkan</option><option value="OTHER">Lainnya</option></select><label>Alasan laporan</label></div>
                    <div class="input-field"><textarea name="details" class="materialize-textarea" maxlength="2000"></textarea><label>Detail tambahan (opsional)</label></div>
                    <button class="btn-small red" type="submit">Kirim laporan</button>
                </form>
            </details>
        @endif
        @if($canModerate)
            <div class="grey lighten-5" style="padding:10px;border-radius:8px;margin:12px 0">
                <strong class="text-small">Moderasi diskusi</strong>
                <form method="POST" action="{{ route('web.student-learning.discussions.moderate', [$courseModel->id, $discussion->id]) }}" class="inline-form">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $discussion->status === 'OPEN' ? 'CLOSED' : 'OPEN' }}">
                    <button class="btn-small {{ $discussion->status === 'OPEN' ? 'red' : 'green' }}" type="submit">{{ $discussion->status === 'OPEN' ? 'Tutup diskusi' : 'Buka kembali' }}</button>
                </form>
                @if($discussion->status !== 'HIDDEN')
                    <form method="POST" action="{{ route('web.student-learning.discussions.moderate', [$courseModel->id, $discussion->id]) }}" class="inline-form">
                        @csrf @method('PATCH')
                        <input type="hidden" name="is_pinned" value="{{ $discussion->is_pinned ? 0 : 1 }}">
                        <button class="btn-small grey darken-1" type="submit">{{ $discussion->is_pinned ? 'Lepas sematan' : 'Sematkan' }}</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('web.student-learning.discussions.moderate', [$courseModel->id, $discussion->id]) }}" class="inline-form">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $discussion->status === 'HIDDEN' ? 'OPEN' : 'HIDDEN' }}">
                    <button class="btn-small red darken-1" type="submit">{{ $discussion->status === 'HIDDEN' ? 'Tampilkan kembali' : 'Sembunyikan' }}</button>
                </form>
            </div>
        @endif
        <div class="grey-text"><i class="material-icons tiny">thumb_up</i> {{ $discussion->reactions_count }} suka
        @if($discussion->reacted_by_me)
            <form class="inline-form" method="POST" action="{{ route('web.student-learning.reactions.destroy', ['type' => 'discussions', 'id' => $discussion->id]) }}">@csrf @method('DELETE')<button class="btn-flat blue-text text-darken-2" type="submit">Disukai</button></form>
        @else
            <form class="inline-form" method="POST" action="{{ route('web.student-learning.reactions.store', ['type' => 'discussions', 'id' => $discussion->id]) }}">@csrf<button class="btn-flat" type="submit"><i class="material-icons left">thumb_up_off_alt</i>Suka</button></form>
        @endif
        </div>
        <div class="divider" style="margin:16px 0"></div>
        <strong>Balasan ({{ $discussion->replies_count }})</strong>
        @foreach($discussion->replies as $reply)
            <div class="grey lighten-4" style="padding:12px;margin-top:10px;border-radius:6px">
                <strong>{{ $reply->user->name }}</strong><small class="grey-text"> · {{ $reply->created_at->format('d M Y H:i') }}</small>
                <p style="white-space:pre-line;margin-bottom:0">{{ $reply->body }}</p>
                @if($reply->user_id === auth()->id() && $discussion->status === 'OPEN')
                    <details style="margin:8px 0">
                        <summary class="blue-text text-darken-2">Edit balasan</summary>
                        <form method="POST" action="{{ route('web.student-learning.discussions.replies.update', [$courseModel->id, $discussion->id, $reply->id]) }}">
                            @csrf @method('PATCH')
                            <div class="input-field"><textarea name="body" class="materialize-textarea" maxlength="10000" required>{{ $reply->body }}</textarea><label class="active">Isi balasan</label></div>
                            <button class="btn-small" type="submit">Simpan perubahan</button>
                        </form>
                    </details>
                @endif
                @if(auth()->user()->hasOrganizationRole($courseModel->organization_id, ['STUDENT']) && $reply->user_id !== auth()->id())
                    <details style="margin:8px 0">
                        <summary class="red-text text-darken-1">Laporkan balasan</summary>
                        <form method="POST" action="{{ route('web.student-learning.discussions.reports.store', [$courseModel->id, $discussion->id]) }}">
                            @csrf
                            <input type="hidden" name="reply_id" value="{{ $reply->id }}">
                            <div class="input-field"><select name="reason" required><option value="" disabled selected>Pilih alasan</option><option value="SPAM">Spam</option><option value="HARASSMENT">Pelecehan/perundungan</option><option value="INAPPROPRIATE">Konten tidak pantas</option><option value="MISINFORMATION">Informasi menyesatkan</option><option value="OTHER">Lainnya</option></select><label>Alasan laporan</label></div>
                            <div class="input-field"><textarea name="details" class="materialize-textarea" maxlength="2000"></textarea><label>Detail tambahan (opsional)</label></div>
                            <button class="btn-small red" type="submit">Kirim laporan</button>
                        </form>
                    </details>
                @endif
                @if($canModerate)
                    <form method="POST" action="{{ route('web.student-learning.discussions.replies.destroy', [$courseModel->id, $discussion->id, $reply->id]) }}" onsubmit="return confirm('Hapus balasan ini? Tindakan ini tidak dapat dibatalkan.')">
                        @csrf @method('DELETE')
                        <button class="btn-flat red-text" type="submit"><i class="material-icons left">delete</i>Hapus balasan</button>
                    </form>
                @endif
                <div class="grey-text"><i class="material-icons tiny">thumb_up</i> {{ $reply->reactions_count }} suka
                @if($reply->reacted_by_me)
                    <form class="inline-form" method="POST" action="{{ route('web.student-learning.reactions.destroy', ['type' => 'replies', 'id' => $reply->id]) }}">@csrf @method('DELETE')<button class="btn-flat blue-text text-darken-2" type="submit">Disukai</button></form>
                @else
                    <form class="inline-form" method="POST" action="{{ route('web.student-learning.reactions.store', ['type' => 'replies', 'id' => $reply->id]) }}">@csrf<button class="btn-flat" type="submit"><i class="material-icons left">thumb_up_off_alt</i>Suka</button></form>
                @endif
                </div>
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
