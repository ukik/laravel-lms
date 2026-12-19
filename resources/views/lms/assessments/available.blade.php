@extends('layouts.app')
@section('content')
<div class="container"><h4>Available assessments</h4>
@forelse($assessments as $item)<div class="card"><div class="card-content"><span class="card-title">{{ $item->title }}</span><p>{{ $item->course->title }} · {{ $item->type }} · {{ $item->questions_count }} questions</p><p>{{ $item->description }}</p><form method="POST" action="{{ route('web.assessments.start', $item->id) }}">@csrf<button class="btn">Start assessment</button></form></div></div>@empty<p>No assessments are currently available.</p>@endforelse
{{ $assessments->links('vendor.pagination.materialize') }}
</div>
@endsection