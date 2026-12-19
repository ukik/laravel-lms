@extends('layouts.app')
@section('content')
@php($oldGradeSubmission = old('_submission'))
@php($canManage = auth()->user()->hasOrganizationPermission(request()->attributes->get('activeOrganization')->id, 'assignment.manage'))
<div class="container"><h4>Submissions · {{ $model->title }}</h4><a href="{{ route('web.assignments.index', $course) }}">Back</a>
@forelse($submissions as $item)<div class="card"><div class="card-content"><span class="card-title">{{ $item->student->name }}</span><p>{{ $item->student->email }} · Submitted {{ $item->submitted_at?->format('d M Y H:i') }}</p><blockquote>{{ $item->content }}</blockquote><p>Status: {{ $item->status }} · Score: {{ $item->score ?? 'Not graded' }}</p>
@if($item->attachments->isNotEmpty())
<p><strong>Attachments:</strong></p><ul class="browser-default">@foreach($item->attachments as $attachment)<li><a href="{{ route('web.course-assets.attachments.download', $attachment->id) }}">{{ $attachment->original_name }}</a></li>@endforeach</ul>
@endif
@if($canManage)<form method="POST" action="{{ route('web.assignments.grade', [$course, $model->id, $item->id]) }}">@csrf @method('PATCH')<input type="hidden" name="_submission" value="{{ $item->id }}"><div class="row"><div class="input-field col s4"><input type="number" name="score" min="0" max="{{ $model->max_score }}" step="0.01" value="{{ ($oldGradeSubmission == $item->id ? old('score', $item->score) : $item->score) }}" required><label class="active">Score (max {{ $model->max_score }})</label></div><div class="input-field col s8"><input name="feedback" value="{{ ($oldGradeSubmission == $item->id ? old('feedback', $item->feedback) : $item->feedback) }}"><label class="active">Feedback</label></div></div><button class="btn">Save grade</button></form>@endif</div></div>@empty<p>No submissions yet.</p>@endforelse
{{ $submissions->links() }}</div>
@endsection