@extends('layouts.app')

@section('title', $course->title)

@section('content')
<div class="mb-6">
    <a href="{{ route('web.courses.index') }}" class="text-sm text-blue-700 hover:underline">← Back to courses</a>
    <h1 class="mt-3 text-2xl font-bold">{{ $course->title }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ $course->slug }} · {{ $course->status }} · {{ $course->visibility }}</p>
</div>
<section class="rounded-xl border bg-white p-6 shadow-sm">
    <h2 class="mb-2 font-semibold">Description</h2>
    <p class="whitespace-pre-line text-sm text-slate-600">{{ $course->description ?: 'No description provided.' }}</p>
    <div class="mt-6 flex flex-wrap gap-4 text-sm">
        <span>Price: {{ $course->currency }} {{ number_format((float) $course->price, 2) }}</span>
        <span>Lessons: {{ $course->lessons_count }}</span>
    </div>
</section>
<section class="mt-6 rounded-xl border bg-white p-6 shadow-sm">
    <h2 class="mb-4 font-semibold">Lessons</h2>
    @forelse ($course->lessons as $lesson)
        <div class="border-b py-3 last:border-0">
            <p class="font-medium">{{ $lesson->title }}</p>
            <p class="text-xs text-slate-500">{{ $lesson->type }} · {{ $lesson->status }}</p>
        </div>
    @empty
        <p class="text-sm text-slate-500">No lessons have been added.</p>
    @endforelse
</section>
@endsection
