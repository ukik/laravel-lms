@extends('layouts.app')
@section('content')
<div class="container"><h4>Activity logs</h4><div class="card-panel"><form method="GET"><div class="row">
<div class="input-field col s12 m2"><select name="event"><option value="">All events</option>@foreach(['CREATE','UPDATE','DELETE'] as $event)<option value="{{ $event }}" @selected(($filters['event']??'')===$event)>{{ $event }}</option>@endforeach</select><label>Event</label></div>
<div class="input-field col s12 m3"><input name="subject_type" value="{{ $filters['subject_type']??'' }}" id="subject_type"><label for="subject_type">Subject type</label></div>
<div class="input-field col s12 m2"><input type="number" name="actor_id" value="{{ $filters['actor_id']??'' }}" id="actor_id"><label for="actor_id">Actor ID</label></div>
<div class="input-field col s12 m2"><input type="date" name="from" value="{{ $filters['from']??'' }}"><label class="active">From</label></div>
<div class="input-field col s12 m2"><input type="date" name="to" value="{{ $filters['to']??'' }}"><label class="active">To</label></div><div class="col s12 m1"><button class="btn">Go</button></div></div></form></div>
<table class="striped responsive-table"><thead><tr><th>Date</th><th>Actor</th><th>Event</th><th>Subject</th><th>Description</th><th>IP</th></tr></thead><tbody>@forelse($logs as $log)<tr><td>{{ $log->created_at->format('d M Y H:i:s') }}</td><td>{{ $log->actor?->name ?? 'System' }}</td><td>{{ $log->event }}</td><td>{{ class_basename($log->subject_type) }} #{{ $log->subject_id }}</td><td>{{ $log->description }}</td><td>{{ $log->ip_address }}</td></tr>@empty<tr><td colspan="6">No activity logs.</td></tr>@endforelse</tbody></table>{{ $logs->links() }}</div>
@endsection