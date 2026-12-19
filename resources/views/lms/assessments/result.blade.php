@extends('layouts.app')
@section('content')
<div class="container"><h4>Assessment result</h4><div class="card-panel"><h5>{{ $run->assessment->title }}</h5><p>Status: {{ $run->status }}</p><p>Score: {{ $run->score }} / {{ $run->max_score }}</p>@if($run->status === 'SUBMITTED')<p>Some answers require manual grading.</p>@endif</div>
@foreach($run->answers as $answer)<div class="card"><div class="card-content"><b>{{ $answer->question->question_text }}</b><p>Your answer: {{ is_array($answer->answer) ? implode(', ', $answer->answer) : $answer->answer }}</p><p>Points: {{ $answer->earned_points }} / {{ $answer->question->points }}</p>@if($answer->feedback)<p>Feedback: {{ $answer->feedback }}</p>@endif</div></div>@endforeach
</div>
@endsection