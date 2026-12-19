@extends('layouts.app')
@section('content')
@php($oldQuestionModal = old('_modal'))
<div class="container"><h4>Questions · {{ $model->title }}</h4><a href="{{ route('web.assessments.index', $course) }}">Back</a>
@if($locked)<div class="card-panel orange lighten-5">Questions cannot be changed after an attempt has started.</div>@endif
@if($canManage && !$locked)
<div class="card-panel"><h5>Add question</h5>
<form method="POST" action="{{ route('web.assessments.questions.store', [$course, $model->id]) }}">@csrf
<div class="input-field"><textarea name="question_text" id="question_text" class="materialize-textarea" required>{{ old('question_text') }}</textarea><label for="question_text">Question</label></div>
<div class="row"><div class="input-field col s12 m6"><select name="question_type"><option value="SINGLE_CHOICE" @selected(old('question_type', 'SINGLE_CHOICE') === 'SINGLE_CHOICE')>Single choice</option><option value="MULTIPLE_CHOICE" @selected(old('question_type') === 'MULTIPLE_CHOICE')>Multiple choice</option><option value="TRUE_FALSE" @selected(old('question_type') === 'TRUE_FALSE')>True / False</option><option value="SHORT_ANSWER" @selected(old('question_type') === 'SHORT_ANSWER')>Short answer</option><option value="ESSAY" @selected(old('question_type') === 'ESSAY')>Essay</option></select><label>Question type</label></div><div class="input-field col s6 m3"><input type="number" step="0.01" min="0.01" name="points" value="{{ old('points', 1) }}" required><label>Points</label></div><div class="input-field col s6 m3"><input type="number" min="0" name="position" value="{{ old('position', $questions->count()) }}" required><label>Position</label></div></div>
<div class="input-field"><textarea name="options_text" id="options_text" class="materialize-textarea">{{ old('options_text') }}</textarea><label for="options_text">Options (one per line)</label></div>
<div class="input-field"><textarea name="correct_answer_text" id="correct_answer_text" class="materialize-textarea">{{ old('correct_answer_text') }}</textarea><label for="correct_answer_text">Correct answer(s), one per line</label></div>
<div class="input-field"><textarea name="explanation" id="explanation" class="materialize-textarea">{{ old('explanation') }}</textarea><label for="explanation">Explanation</label></div><button class="btn">Add question</button></form></div>
@endif
@foreach($questions as $question)<div class="card"><div class="card-content"><span class="card-title">{{ $loop->iteration }}. {{ $question->question_text }}</span><p>{{ $question->question_type }} · {{ $question->points }} points</p>@if($question->options)<ul class="browser-default">@foreach($question->options as $option)<li>{{ $option }}</li>@endforeach</ul>@endif
@if($canManage && !$locked)
<a href="#question-edit-{{ $question->id }}" class="btn-small blue modal-trigger">Edit</a>
<div id="question-edit-{{ $question->id }}" class="modal"><form method="POST" action="{{ route('web.assessments.questions.update', [$course, $model->id, $question->id]) }}">@csrf @method('PATCH')<input type="hidden" name="_modal" value="question-edit-{{ $question->id }}">
<div class="modal-content"><h5>Edit question</h5>
<div class="input-field"><textarea name="question_text" id="question-text-{{ $question->id }}" class="materialize-textarea" required>{{ ($oldQuestionModal === 'question-edit-'.$question->id ? old('question_text', $question->question_text) : $question->question_text) }}</textarea><label class="active" for="question-text-{{ $question->id }}">Question</label></div>
<div class="row"><div class="input-field col s12 m6"><select name="question_type">@foreach(['SINGLE_CHOICE'=>'Single choice','MULTIPLE_CHOICE'=>'Multiple choice','TRUE_FALSE'=>'True / False','SHORT_ANSWER'=>'Short answer','ESSAY'=>'Essay'] as $type => $label)<option value="{{ $type }}" @selected(($oldQuestionModal === 'question-edit-'.$question->id ? old('question_type', $question->question_type) : $question->question_type) === $type)>{{ $label }}</option>@endforeach</select><label>Question type</label></div>
<div class="input-field col s6 m3"><input type="number" step="0.01" min="0.01" name="points" value="{{ ($oldQuestionModal === 'question-edit-'.$question->id ? old('points', $question->points) : $question->points) }}" required><label class="active">Points</label></div>
<div class="input-field col s6 m3"><input type="number" min="0" name="position" value="{{ ($oldQuestionModal === 'question-edit-'.$question->id ? old('position', $question->position) : $question->position) }}" required><label class="active">Position</label></div></div>
<div class="input-field"><textarea name="options_text" id="options-{{ $question->id }}" class="materialize-textarea">{{ ($oldQuestionModal === 'question-edit-'.$question->id ? old('options_text', implode("\n", $question->options ?? [])) : implode("\n", $question->options ?? [])) }}</textarea><label class="active" for="options-{{ $question->id }}">Options (one per line)</label></div>
<div class="input-field"><textarea name="correct_answer_text" id="correct-{{ $question->id }}" class="materialize-textarea">{{ ($oldQuestionModal === 'question-edit-'.$question->id ? old('correct_answer_text', implode("\n", $question->correct_answer ?? [])) : implode("\n", $question->correct_answer ?? [])) }}</textarea><label class="active" for="correct-{{ $question->id }}">Correct answer(s), one per line</label></div>
<div class="input-field"><textarea name="explanation" id="explanation-{{ $question->id }}" class="materialize-textarea">{{ ($oldQuestionModal === 'question-edit-'.$question->id ? old('explanation', $question->explanation) : $question->explanation) }}</textarea><label class="active" for="explanation-{{ $question->id }}">Explanation</label></div>
</div><div class="modal-footer"><button class="btn">Save changes</button><a href="#!" class="modal-close btn-flat">Cancel</a></div></form></div>
@endif
@if($canManage && !$locked)
<form method="POST" action="{{ route('web.assessments.questions.destroy', [$course, $model->id, $question->id]) }}" onsubmit="return confirm('Delete this question?')">@csrf @method('DELETE')<button class="btn-small red">Delete</button></form>
@endif
</div></div>@endforeach
</div>
@endsection