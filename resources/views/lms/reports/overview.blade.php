@extends('layouts.app')
@section('content')
<div class="container"><h4>Organization reports</h4><div class="row">
@foreach(['students'=>'Active students','teachers'=>'Active teachers','published_courses'=>'Published courses','active_course_enrollments'=>'Active enrollments','completed_course_enrollments'=>'Completed courses','published_announcements'=>'Published announcements'] as $key=>$label)<div class="col s12 m6 l4"><div class="card"><div class="card-content"><span class="grey-text">{{ $label }}</span><h4>{{ number_format($stats[$key]) }}</h4></div></div></div>@endforeach
</div><div class="card"><div class="card-content"><span class="card-title">Today's attendance</span><div class="row">@foreach($stats['attendance_today'] as $status=>$count)<div class="col s6 m3"><h5>{{ $count }}</h5><span>{{ ucfirst($status) }}</span></div>@endforeach</div></div></div>
<div class="collection"><a class="collection-item" href="{{ route('web.reports.courses') }}">Course report</a><a class="collection-item" href="{{ route('web.reports.attendance') }}">Attendance report</a></div></div>
@endsection