@extends('layouts.app')
@section('title', 'Kursus')
@section('content')
<div class="row valign-wrapper"><div class="col s12 m8"><h4 class="page-title">Kursus</h4><p class="grey-text">{{ $organization->name }}</p></div><div class="col s12 m4 right-align">@if(auth()->user()->hasOrganizationPermission($organization->id, 'course.manage'))<a href="{{ route('web.courses.create') }}" class="btn"><i class="material-icons left">add</i>Buat Kursus</a>@endif</div></div>
<div class="card"><div class="card-content">
    <table class="highlight responsive-table js-datatable"><thead><tr><th>Kursus</th><th>Status</th><th>Visibilitas</th><th>Materi</th><th>Aksi</th></tr></thead><tbody>
    @forelse($courses as $course)<tr><td><a href="{{ route('web.courses.show', $course) }}">{{ $course->title }}</a><div class="grey-text text-small">{{ $course->slug }}</div></td><td>{{ $course->status }}</td><td>{{ $course->visibility }}</td><td>{{ $course->lessons_count }}</td><td>@if(auth()->user()->hasOrganizationPermission($organization->id, 'course.manage'))<form method="POST" action="{{ route('web.courses.destroy', $course) }}" onsubmit="return confirm('Hapus kursus ini?')">@csrf @method('DELETE')<button class="btn-flat red-text">Hapus</button></form>@endif</td></tr>
    @empty<tr><td colspan="5" class="center grey-text">Belum ada kursus.</td></tr>@endforelse
    </tbody></table>
    <div class="section">{{ $courses->links() }}</div>
</div><div class="card-action"></div></div>
@endsection