@extends('layouts.app')
@section('content')
<div class="container"><h4>{{ $model->title }}</h4><p>Time limit: {{ $model->time_limit_minutes ? $model->time_limit_minutes.' minutes' : 'No time limit' }}</p>
<form method="POST" action="{{ route('web.assessments.submit', [$model->id, $attempt->id]) }}">@csrf
@foreach($questions as $question)<div class="card"><div class="card-content"><span class="card-title">{{ $loop->iteration }}. {{ $question->question_text }}</span><p>{{ $question->points }} points</p>
@if(in_array($question->question_type, ['SINGLE_CHOICE','TRUE_FALSE']))
<input type="hidden" name="answers[{{ $question->id }}]" value="">
@foreach(($question->options ?? ['True','False']) as $option)<p><label><input class="with-gap" type="radio" name="answers[{{ $question->id }}]" value="{{ $option }}" @checked(old('answers.'.$question->id) === $option)><span>{{ $option }}</span></label></p>@endforeach
@elseif($question->question_type === 'MULTIPLE_CHOICE')
<input type="hidden" name="answers[{{ $question->id }}][]" value="">
@foreach(($question->options ?? []) as $option)<p><label><input type="checkbox" name="answers[{{ $question->id }}][]" value="{{ $option }}" @checked(in_array($option, (array) old('answers.'.$question->id, []), true))><span>{{ $option }}</span></label></p>@endforeach
@else<div class="input-field"><textarea class="materialize-textarea" name="answers[{{ $question->id }}]">{{ old('answers.'.$question->id) }}</textarea><label>Your answer</label></div>@endif
</div></div>@endforeach
<button class="btn-large" onclick="return confirm('Submit your answers?')">Submit assessment</button></form></div>
@endsection