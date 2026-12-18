@extends('layouts.app')
@section('content')
<div class="container"><h4>My assignments</h4>
@forelse($assignments as $item)<div class="card"><div class="card-content"><span class="card-title">{{ $item->title }}</span><p>{{ $item->course->title }} · Due {{ $item->due_at?->format('d M Y H:i') ?? 'No deadline' }}</p><p>{{ $item->instructions }}</p>
@php($submission = $item->submissions->first())
@if($submission)<p>Status: {{ $submission->status }} · Score: {{ $submission->score ?? 'Not graded' }}</p>@if($submission->feedback)<p>Feedback: {{ $submission->feedback }}</p>@endif@endif
@if(!$item->due_at || now()->lte($item->due_at))<form method="POST" action="{{ route('web.assignments.submit', $item->id) }}">@csrf<div class="input-field"><textarea class="materialize-textarea" name="content" required>{{ $submission?->content }}</textarea><label class="active">Your submission</label></div><button class="btn">Submit / Update</button></form>@endif
</div></div>@empty<p>No assignments available.</p>@endforelse
</div>
@endsection