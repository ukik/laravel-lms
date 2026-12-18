@extends('layouts.app')
@section('content')
<div class="container">
    <div class="section"><h4>Assessments · {{ $model->title }}</h4><a href="{{ route('web.courses.show', $model->id) }}">Back to course</a></div>
    <div class="card-panel">
        <h5>Create assessment</h5>
        <form method="POST" action="{{ route('web.assessments.store', $model->id) }}">@csrf
            <div class="input-field"><input name="title" id="title" required maxlength="180"><label for="title">Title</label></div>
            <div class="input-field"><textarea name="description" id="description" class="materialize-textarea"></textarea><label for="description">Description</label></div>
            <div class="row">
                <div class="input-field col s12 m3"><select name="type"><option value="QUIZ">Quiz</option><option value="EXAM">Exam</option></select><label>Type</label></div>
                <div class="input-field col s12 m3"><select name="status"><option value="DRAFT">Draft</option><option value="PUBLISHED">Published</option></select><label>Status</label></div>
                <div class="input-field col s12 m3"><input type="number" name="time_limit_minutes" min="1"><label>Time limit (minutes)</label></div>
                <div class="input-field col s12 m3"><input type="number" name="max_attempts" min="1" max="20" value="1" required><label>Max attempts</label></div>
            </div>
            <div class="row"><div class="input-field col s12 m6"><input type="datetime-local" name="available_from"><label class="active">Available from</label></div><div class="input-field col s12 m6"><input type="datetime-local" name="available_until"><label class="active">Available until</label></div></div>
            <button class="btn waves-effect">Create</button>
        </form>
    </div>
    <div class="card"><div class="card-content"><span class="card-title">Assessment list</span>
        <table class="striped responsive-table"><thead><tr><th>Title</th><th>Status</th><th>Questions</th><th>Attempts</th><th>Actions</th></tr></thead><tbody>
        @forelse($assessments as $item)<tr><td>{{ $item->title }}</td><td>{{ $item->status }}</td><td>{{ $item->questions_count }}</td><td>{{ $item->attempts_count }}</td><td><a class="btn-small" href="{{ route('web.assessments.questions', [$model->id, $item->id]) }}">Questions</a> <a class="btn-small blue" href="{{ route('web.assessments.attempts', [$model->id, $item->id]) }}">Submissions</a><form class="inline" method="POST" action="{{ route('web.assessments.destroy', [$model->id, $item->id]) }}" onsubmit="return confirm('Delete assessment?')">@csrf @method('DELETE')<button class="btn-small red">Delete</button></form></td></tr>@empty<tr><td colspan="5">No assessments yet.</td></tr>@endforelse
        </tbody></table>{{ $assessments->links() }}
    </div></div>
</div>
@endsection