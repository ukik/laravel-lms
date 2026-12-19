@extends('layouts.app')
@section('content')
@php($oldAssignmentSubmission = old('_assignment'))
<div class="container"><h4>My assignments</h4>
@forelse($assignments as $item)<div class="card"><div class="card-content"><span class="card-title">{{ $item->title }}</span><p>{{ $item->course->title }} · Due {{ $item->due_at?->format('d M Y H:i') ?? 'No deadline' }}</p><p>{{ $item->instructions }}</p>
@php($submission = $item->submissions->first())
@if($submission)
<p>Status: {{ $submission->status }} · Score: {{ $submission->score ?? 'Not graded' }}</p>
@if($submission->feedback)<p>Feedback: {{ $submission->feedback }}</p>@endif
@if($submission->attachments->isNotEmpty())
<p><strong>Lampiran:</strong></p><ul class="browser-default">@foreach($submission->attachments as $attachment)<li><a href="{{ route('web.course-assets.attachments.download', $attachment->id) }}">{{ $attachment->original_name }}</a> @if((!$item->due_at || now()->lte($item->due_at)) && $submission->status !== 'GRADED')<form method="POST" action="{{ route('web.course-assets.attachments.destroy', $attachment->id) }}" class="inline-form" onsubmit="return confirm('Hapus lampiran ini?')">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus</button></form>@endif</li>@endforeach</ul>
@endif
@if((!$item->due_at || now()->lte($item->due_at)) && $submission->status !== 'GRADED')
<form method="POST" enctype="multipart/form-data" action="{{ route('web.course-assets.submissions.attachments.store', [$item->id, $submission->id]) }}">@csrf
<div class="file-field input-field"><div class="btn-small"><span>Lampiran</span><input type="file" name="file" required></div><div class="file-path-wrapper"><input class="file-path" type="text" placeholder="Tambahkan lampiran (maks. 10 MB)"></div></div>
<button class="btn-small">Upload lampiran</button>
</form>
@endif
@endif
@if($submission?->status === 'GRADED')<p class="green-text">Tugas sudah dinilai dan dikunci. Pengiriman ulang tidak tersedia.</p>@elseif(!$item->due_at || now()->lte($item->due_at))<form method="POST" action="{{ route('web.assignments.submit', $item->id) }}">@csrf<input type="hidden" name="_assignment" value="{{ $item->id }}"><div class="input-field"><textarea class="materialize-textarea" name="content" required>{{ $oldAssignmentSubmission == $item->id ? old('content', $submission?->content) : $submission?->content }}</textarea><label class="active">Your submission</label></div><button class="btn">Submit / Update</button></form>@endif
</div></div>@empty<p>No assignments available.</p>@endforelse
{{ $assignments->links('vendor.pagination.materialize') }}
</div>
@endsection