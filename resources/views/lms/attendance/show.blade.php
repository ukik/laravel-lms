@extends('layouts.app')
@section('content')
@php($canManageAttendance = auth()->user()->hasOrganizationPermission(request()->attributes->get('activeOrganization')->id, 'lms.attendance.manage'))
<div class="container"><h4>{{ $session->title }}</h4><p>{{ $session->classroom->name }} · {{ $session->attendance_date->format('d M Y') }}</p><a href="{{ route('web.attendance.index') }}">Back</a>
@if($canManageAttendance)<form method="POST" action="{{ route('web.attendance.mark',$session->id) }}">@csrf @method('PUT')
<table class="striped responsive-table"><thead><tr><th>Student</th><th>Email</th><th>Status</th><th>Note</th></tr></thead><tbody>
@forelse($students as $enrollment)@php($student=$enrollment->student)@php($record=$records->get($student->id))
<tr><td>{{ $student->name }}</td><td>{{ $student->email }}</td><td><select name="records[{{ $loop->index }}][status]">@foreach(['PRESENT','ABSENT','LATE','EXCUSED'] as $status)<option value="{{ $status }}" @selected(old('records.'.$loop->index.'.status', $record?->status ?? 'PRESENT') === $status)>{{ $status }}</option>@endforeach</select><input type="hidden" name="records[{{ $loop->index }}][student_id]" value="{{ $student->id }}"></td><td><input name="records[{{ $loop->index }}][note]" value="{{ old('records.'.$loop->index.'.note', $record?->note) }}"></td></tr>
@empty<tr><td colspan="4">No active students enrolled in this classroom.</td></tr>@endforelse
</tbody></table>@if($students->isNotEmpty())<button class="btn">Save attendance</button>@endif</form>@else<table class="striped responsive-table"><thead><tr><th>Student</th><th>Status</th><th>Note</th></tr></thead><tbody>@forelse($students as $enrollment)@php($record=$records->get($enrollment->student_id))<tr><td>{{ $enrollment->student->name }}</td><td>{{ $record?->status ?? '—' }}</td><td>{{ $record?->note ?? '—' }}</td></tr>@empty<tr><td colspan="3">No active students enrolled in this classroom.</td></tr>@endforelse</tbody></table>@endif</div>
@endsection