@extends('layouts.app')
@section('content')
@php($oldAssessmentDetails = old('_details'))
@php($canManage = auth()->user()->hasOrganizationPermission(request()->attributes->get('activeOrganization')->id, 'assessment.manage'))
<div class="container">
    <div class="section"><h4>Assessments · {{ $model->title }}</h4><a href="{{ route('web.courses.show', $model->id) }}">Back to course</a></div>
    @if($canManage)
    <div class="card-panel">
        <h5>Create assessment</h5>
        <form method="POST" action="{{ route('web.assessments.store', $model->id) }}">@csrf<input type="hidden" name="_details" value="assessment-create">
            <div class="input-field"><input name="title" id="title" value="{{ ($oldAssessmentDetails === 'assessment-create' ? old('title') : '') }}" required maxlength="180"><label for="title">Title</label></div>
            <div class="input-field"><textarea name="description" id="description" class="materialize-textarea">{{ ($oldAssessmentDetails === 'assessment-create' ? old('description') : '') }}</textarea><label for="description">Description</label></div>
            <div class="row">
                <div class="input-field col s12 m3"><select name="type"><option value="QUIZ" @selected(($oldAssessmentDetails === 'assessment-create' ? old('type', 'QUIZ') : 'QUIZ') === 'QUIZ')>Quiz</option><option value="EXAM" @selected(($oldAssessmentDetails === 'assessment-create' ? old('type') : null) === 'EXAM')>Exam</option></select><label>Type</label></div>
                <div class="input-field col s12 m3"><select name="status"><option value="DRAFT" @selected(($oldAssessmentDetails === 'assessment-create' ? old('status', 'DRAFT') : 'DRAFT') === 'DRAFT')>Draft</option><option value="PUBLISHED" @selected(($oldAssessmentDetails === 'assessment-create' ? old('status') : null) === 'PUBLISHED')>Published</option></select><label>Status</label></div>
                <div class="input-field col s12 m3"><input type="number" name="time_limit_minutes" min="1" value="{{ ($oldAssessmentDetails === 'assessment-create' ? old('time_limit_minutes') : '') }}"><label>Time limit (minutes)</label></div>
                <div class="input-field col s12 m3"><input type="number" name="max_attempts" min="1" max="20" value="{{ ($oldAssessmentDetails === 'assessment-create' ? old('max_attempts', 1) : 1) }}" required><label>Max attempts</label></div>
            </div>
            <div class="row"><div class="input-field col s12 m6"><input type="datetime-local" name="available_from" value="{{ ($oldAssessmentDetails === 'assessment-create' ? old('available_from') : '') }}"><label class="active">Available from</label></div><div class="input-field col s12 m6"><input type="datetime-local" name="available_until" value="{{ ($oldAssessmentDetails === 'assessment-create' ? old('available_until') : '') }}"><label class="active">Available until</label></div></div>
            <button class="btn waves-effect">Create</button>
        </form>
    </div>
    @endif
    <div class="card"><div class="card-content"><span class="card-title">Assessment list</span>
        <table class="striped responsive-table js-datatable"><thead><tr><th>Title</th><th>Status</th><th>Questions</th><th>Attempts</th><th>Actions</th></tr></thead><tbody>
        @forelse($assessments as $item)<tr><td>{{ $item->title }}</td><td>{{ $item->status }}</td><td>{{ $item->questions_count }}</td><td>{{ $item->attempts_count }}</td><td><a class="btn-small" href="{{ route('web.assessments.questions', [$model->id, $item->id]) }}">Questions</a> <a class="btn-small blue" href="{{ route('web.assessments.attempts', [$model->id, $item->id]) }}">Submissions</a>
            @if($canManage)
                <details id="assessment-edit-{{ $item->id }}" style="margin-top:10px"><summary class="blue-text" style="cursor:pointer">Edit</summary>
                    <form method="POST" action="{{ route('web.assessments.update', [$model->id, $item->id]) }}">@csrf @method('PATCH')<input type="hidden" name="_details" value="assessment-edit-{{ $item->id }}">
                        <div class="input-field"><input name="title" value="{{ $oldAssessmentDetails === 'assessment-edit-'.$item->id ? old('title', $item->title) : $item->title }}" required maxlength="180"><label class="active">Title</label></div>
                        <div class="input-field"><textarea name="description" class="materialize-textarea">{{ $oldAssessmentDetails === 'assessment-edit-'.$item->id ? old('description', $item->description) : $item->description }}</textarea><label class="active">Description</label></div>
                        <div class="row">
                            <div class="input-field col s12 m3"><select name="type"><option value="QUIZ" @selected(($oldAssessmentDetails === 'assessment-edit-'.$item->id ? old('type', $item->type) : $item->type) === 'QUIZ')>Quiz</option><option value="EXAM" @selected(($oldAssessmentDetails === 'assessment-edit-'.$item->id ? old('type', $item->type) : $item->type) === 'EXAM')>Exam</option></select><label>Type</label></div>
                            <div class="input-field col s12 m3"><select name="status">@foreach(['DRAFT','PUBLISHED','ARCHIVED'] as $status)<option value="{{ $status }}" @selected(($oldAssessmentDetails === 'assessment-edit-'.$item->id ? old('status', $item->status) : $item->status) === $status)>{{ $status }}</option>@endforeach</select><label>Status</label></div>
                            <div class="input-field col s12 m3"><input type="number" name="time_limit_minutes" min="1" value="{{ ($oldAssessmentDetails === 'assessment-edit-'.$item->id ? old('time_limit_minutes', $item->time_limit_minutes) : $item->time_limit_minutes) }}"><label class="active">Time limit (minutes)</label></div>
                            <div class="input-field col s12 m3"><input type="number" name="max_attempts" min="1" max="20" value="{{ ($oldAssessmentDetails === 'assessment-edit-'.$item->id ? old('max_attempts', $item->max_attempts) : $item->max_attempts) }}" required><label class="active">Max attempts</label></div>
                        </div>
                        <div class="row"><div class="input-field col s12 m6"><input type="datetime-local" name="available_from" value="{{ ($oldAssessmentDetails === 'assessment-edit-'.$item->id ? old('available_from', $item->available_from?->format('Y-m-d\\TH:i')) : $item->available_from?->format('Y-m-d\\TH:i')) }}"><label class="active">Available from</label></div><div class="input-field col s12 m6"><input type="datetime-local" name="available_until" value="{{ ($oldAssessmentDetails === 'assessment-edit-'.$item->id ? old('available_until', $item->available_until?->format('Y-m-d\\TH:i')) : $item->available_until?->format('Y-m-d\\TH:i')) }}"><label class="active">Available until</label></div></div>
                        <button class="btn-small">Save changes</button>
                    </form>
                </details>
            @endif
            @if($canManage)<form class="inline" method="POST" action="{{ route('web.assessments.destroy', [$model->id, $item->id]) }}" onsubmit="return confirm('Delete assessment?')">@csrf @method('DELETE')<button class="btn-small red">Delete</button></form>@endif</td></tr>@empty<tr><td colspan="5">No assessments yet.</td></tr>@endforelse
        </tbody></table>
        <div class="section">{{ $assessments->links() }}</div>
    </div></div>
</div>
@endsection