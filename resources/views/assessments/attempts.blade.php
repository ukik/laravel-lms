@extends('layouts.app')
@section('content')
@php($canManage = auth()->user()->hasOrganizationPermission(request()->attributes->get('activeOrganization')->id, 'assessment.manage'))
<div class="container"><h4>Assessment submissions · {{ $model->title }}</h4><a href="{{ route('web.assessments.index', $course) }}">Back</a>
@foreach($attempts as $run)@php($manualAnswers = $run->answers->filter(fn ($answer) => !in_array($answer->question->question_type, ['SINGLE_CHOICE','MULTIPLE_CHOICE','TRUE_FALSE'])))<div class="card"><div class="card-content"><span class="card-title">{{ $run->user->name }} · {{ $run->status }}</span><p>{{ $run->user->email }} · Score {{ $run->score }} / {{ $run->max_score }}</p>
@if($canManage && $manualAnswers->isNotEmpty())<form method="POST" action="{{ route('web.assessments.grade', [$course, $model->id, $run->id]) }}">@csrf @method('PATCH')
@foreach($manualAnswers as $answer)<div class="divider" style="margin:16px 0"></div><p><b>{{ $answer->question->question_text }}</b></p><p>{{ $answer->answer }}</p><div class="row"><div class="input-field col s4"><input type="number" min="0" max="{{ $answer->question->points }}" step="0.01" name="grades[{{ $answer->id }}][earned_points]" value="{{ $answer->earned_points }}"><label class="active">Points (max {{ $answer->question->points }})</label></div><div class="input-field col s8"><input name="grades[{{ $answer->id }}][feedback]" value="{{ $answer->feedback }}"><label class="active">Feedback</label></div></div>@endforeach
<button class="btn">Save grading</button></form>@endif</div></div>@endforeach
{{ $attempts->links() }}</div>
@endsection