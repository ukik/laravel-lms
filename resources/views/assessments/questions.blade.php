@extends('layouts.app')
@section('content')
<div class="container"><h4>Questions · {{ $model->title }}</h4><a href="{{ route('web.assessments.index', $course) }}">Back</a>
<div class="card-panel"><h5>Add question</h5>
<form method="POST" action="{{ route('web.assessments.questions.store', [$course, $model->id]) }}">@csrf
<div class="input-field"><textarea name="question_text" id="question_text" class="materialize-textarea" required></textarea><label for="question_text">Question</label></div>
<div class="row"><div class="input-field col s12 m6"><select name="question_type"><option value="SINGLE_CHOICE">Single choice</option><option value="MULTIPLE_CHOICE">Multiple choice</option><option value="TRUE_FALSE">True / False</option><option value="SHORT_ANSWER">Short answer</option><option value="ESSAY">Essay</option></select><label>Question type</label></div><div class="input-field col s6 m3"><input type="number" step="0.01" min="0.01" name="points" value="1" required><label>Points</label></div><div class="input-field col s6 m3"><input type="number" min="0" name="position" value="{{ $questions->count() }}" required><label>Position</label></div></div>
<div class="input-field"><textarea name="options_text" id="options_text" class="materialize-textarea"></textarea><label for="options_text">Options (one per line)</label></div>
<div class="input-field"><textarea name="correct_answer_text" id="correct_answer_text" class="materialize-textarea"></textarea><label for="correct_answer_text">Correct answer(s), one per line</label></div>
<div class="input-field"><textarea name="explanation" id="explanation" class="materialize-textarea"></textarea><label for="explanation">Explanation</label></div><button class="btn">Add question</button></form></div>
@foreach($questions as $question)<div class="card"><div class="card-content"><span class="card-title">{{ $loop->iteration }}. {{ $question->question_text }}</span><p>{{ $question->question_type }} · {{ $question->points }} points</p>@if($question->options)<ul class="browser-default">@foreach($question->options as $option)<li>{{ $option }}</li>@endforeach</ul>@endif
<form method="POST" action="{{ route('web.assessments.questions.destroy', [$course, $model->id, $question->id]) }}" onsubmit="return confirm('Delete this question?')">@csrf @method('DELETE')<button class="btn-small red">Delete</button></form></div></div>@endforeach
</div>
@endsection