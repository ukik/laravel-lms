@extends('layouts.app')

@section('title', 'Courses')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold">Courses</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $organization->name }}</p>
    </div>
    @if (auth()->user()->hasOrganizationPermission($organization->id, 'course.manage'))
        <a href="{{ route('web.courses.create') }}" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Create course</a>
    @endif
</div>

<div class="overflow-hidden rounded-xl border bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-600">
            <tr><th class="px-4 py-3">Course</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Visibility</th><th class="px-4 py-3">Lessons</th><th class="px-4 py-3"></th></tr>
        </thead>
        <tbody>
            @forelse ($courses as $course)
                <tr class="border-t">
                    <td class="px-4 py-3"><a class="font-medium text-blue-700 hover:underline" href="{{ route('web.courses.show', $course) }}">{{ $course->title }}</a><p class="text-xs text-slate-500">{{ $course->slug }}</p></td>
                    <td class="px-4 py-3">{{ $course->status }}</td>
                    <td class="px-4 py-3">{{ $course->visibility }}</td>
                    <td class="px-4 py-3">{{ $course->lessons_count }}</td>
                    <td class="px-4 py-3 text-right">
                        @if (auth()->user()->hasOrganizationPermission($organization->id, 'course.manage'))
                            <form method="POST" action="{{ route('web.courses.destroy', $course) }}" onsubmit="return confirm('Delete this course?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 hover:underline">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No courses found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $courses->links() }}</div>
@endsection
