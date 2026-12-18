@extends('layouts.app')

@section('title', 'Create course')

@section('content')
<div class="max-w-3xl rounded-xl border bg-white p-6 shadow-sm">
    <h1 class="mb-6 text-2xl font-bold">Create course</h1>
    <form method="POST" action="{{ route('web.courses.store') }}" class="grid gap-4 md:grid-cols-2">
        @csrf
        <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium">Title</label>
            <input name="title" value="{{ old('title') }}" required class="w-full rounded-lg border px-3 py-2">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Slug (optional)</label>
            <input name="slug" value="{{ old('slug') }}" class="w-full rounded-lg border px-3 py-2">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Teacher assignment ID (optional)</label>
            <input name="teacher_assignment_id" type="number" value="{{ old('teacher_assignment_id') }}" class="w-full rounded-lg border px-3 py-2">
        </div>
        <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium">Description</label>
            <textarea name="description" rows="5" class="w-full rounded-lg border px-3 py-2">{{ old('description') }}</textarea>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Visibility</label>
            <select name="visibility" class="w-full rounded-lg border px-3 py-2"><option value="PRIVATE">Private</option><option value="PUBLIC" @selected(old('visibility') === 'PUBLIC')>Public</option></select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Status</label>
            <select name="status" class="w-full rounded-lg border px-3 py-2"><option value="DRAFT">Draft</option><option value="PUBLISHED" @selected(old('status') === 'PUBLISHED')>Published</option><option value="ARCHIVED" @selected(old('status') === 'ARCHIVED')>Archived</option></select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Price</label>
            <input name="price" type="number" min="0" step="0.01" value="{{ old('price', 0) }}" class="w-full rounded-lg border px-3 py-2">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Currency</label>
            <input name="currency" maxlength="3" value="{{ old('currency', 'IDR') }}" class="w-full rounded-lg border px-3 py-2">
        </div>
        <div class="flex gap-3 md:col-span-2">
            <button class="rounded-lg bg-blue-700 px-5 py-2 font-semibold text-white">Save course</button>
            <a href="{{ route('web.courses.index') }}" class="rounded-lg border px-5 py-2">Cancel</a>
        </div>
    </form>
</div>
@endsection
