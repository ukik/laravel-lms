@extends('layouts.app')
@section('content')
@php($oldAssignmentDetails = old('_details'))
@php($canManage = auth()->user()->hasOrganizationPermission(request()->attributes->get('activeOrganization')->id, 'assignment.manage'))
<div class="container"><h4>Assignments · {{ $model->title }}</h4><a href="{{ route('web.courses.show', $model->id) }}">Back to course</a>
@if($canManage)<div class="card-panel"><h5>Create assignment</h5><form method="POST" action="{{ route('web.assignments.store', $model->id) }}">@csrf
<div class="input-field"><input name="title" id="title" value="{{ old('title') }}" required><label for="title">Title</label></div><div class="input-field"><textarea name="instructions" id="instructions" class="materialize-textarea">{{ old('instructions') }}</textarea><label for="instructions">Instructions</label></div>
<div class="row"><div class="input-field col s12 m4"><input type="datetime-local" name="due_at" value="{{ old('due_at') }}"><label class="active">Due date</label></div><div class="input-field col s6 m4"><input type="number" name="max_score" min="0.01" step="0.01" value="{{ old('max_score', 100) }}" required><label>Maximum score</label></div><div class="input-field col s6 m4"><select name="status"><option value="DRAFT" @selected(old('status', 'DRAFT') === 'DRAFT')>Draft</option><option value="PUBLISHED" @selected(old('status') === 'PUBLISHED')>Published</option></select><label>Status</label></div></div><button class="btn">Create assignment</button></form></div>@endif
<table class="striped responsive-table js-datatable"><thead><tr><th>Title</th><th>Due</th><th>Status</th><th>Submissions</th><th>Actions</th></tr></thead><tbody>@forelse($assignments as $item)<tr><td>{{ $item->title }}</td><td>{{ $item->due_at?->format('d M Y H:i') ?? '—' }}</td><td>{{ $item->status }}</td><td>{{ $item->submissions_count }}</td><td><a class="btn-small" href="{{ route('web.assignments.submissions', [$model->id, $item->id]) }}">Submissions</a>
            @if($canManage)<details id="assignment-edit-{{ $item->id }}" style="margin-top:10px"><summary class="blue-text" style="cursor:pointer">Edit</summary>
                <form method="POST" action="{{ route('web.assignments.update', [$model->id, $item->id]) }}">@csrf @method('PATCH')<input type="hidden" name="_details" value="assignment-edit-{{ $item->id }}">
                    <div class="input-field"><input name="title" value="{{ $oldAssignmentDetails === 'assignment-edit-'.$item->id ? old('title', $item->title) : $item->title }}" required maxlength="180"><label class="active">Title</label></div>
                    <div class="input-field"><textarea name="instructions" class="materialize-textarea">{{ $oldAssignmentDetails === 'assignment-edit-'.$item->id ? old('instructions', $item->instructions) : $item->instructions }}</textarea><label class="active">Instructions</label></div>
                    <div class="row">
                        <div class="input-field col s12 m4"><input type="datetime-local" name="due_at" value="{{ ($oldAssignmentDetails === 'assignment-edit-'.$item->id ? old('due_at', $item->due_at?->format('Y-m-d\\TH:i')) : $item->due_at?->format('Y-m-d\\TH:i')) }}"><label class="active">Due date</label></div>
                        <div class="input-field col s6 m4"><input type="number" name="max_score" min="0.01" step="0.01" value="{{ ($oldAssignmentDetails === 'assignment-edit-'.$item->id ? old('max_score', $item->max_score) : $item->max_score) }}" required><label class="active">Maximum score</label></div>
                        <div class="input-field col s6 m4"><select name="status">@foreach(['DRAFT','PUBLISHED','ARCHIVED'] as $status)<option value="{{ $status }}" @selected(($oldAssignmentDetails === 'assignment-edit-'.$item->id ? old('status', $item->status) : $item->status) === $status)>{{ $status }}</option>@endforeach</select><label>Status</label></div>
                    </div>
                    <button class="btn-small">Save changes</button>
                </form>
            </details>
            <form class="inline" method="POST" action="{{ route('web.assignments.destroy', [$model->id, $item->id]) }}" onsubmit="return confirm('Delete assignment?')">@csrf @method('DELETE')<button class="btn-small red">Delete</button></form>@endif</td></tr>@empty<tr><td colspan="5">No assignments.</td></tr>@endforelse</tbody></table>
<div class="section">{{ $assignments->links() }}</div>
</div>
@endsection