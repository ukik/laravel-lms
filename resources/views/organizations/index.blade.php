@extends('layouts.app')

@section('title', 'Organizations')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold">Organizations</h1>
        <p class="mt-1 text-sm text-slate-500">Choose the organization you want to manage.</p>
    </div>
</div>

<div class="grid gap-4 md:grid-cols-2">
    @forelse ($organizations as $organization)
        <section class="rounded-xl border bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="font-semibold">{{ $organization->name }}</h2>
                    <p class="text-sm text-slate-500">{{ $organization->slug }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $organization->members_count }} members</p>
                </div>
                @if ((int) session('active_organization_id') === (int) $organization->id)
                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>
                @endif
            </div>
            <form method="POST" action="{{ route('web.organizations.switch', $organization) }}" class="mt-4">
                @csrf
                <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Open organization</button>
            </form>
        </section>
    @empty
        <p class="text-sm text-slate-500">You are not a member of an organization yet.</p>
    @endforelse
</div>

<section class="mt-8 max-w-2xl rounded-xl border bg-white p-5 shadow-sm">
    <h2 class="mb-4 text-lg font-semibold">Create organization</h2>
    <form method="POST" action="{{ route('web.organizations.store') }}" class="grid gap-4 md:grid-cols-2">
        @csrf
        <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium">Organization name</label>
            <input name="name" value="{{ old('name') }}" required class="w-full rounded-lg border px-3 py-2">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Slug (optional)</label>
            <input name="slug" value="{{ old('slug') }}" class="w-full rounded-lg border px-3 py-2">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Email (optional)</label>
            <input name="email" type="email" value="{{ old('email') }}" class="w-full rounded-lg border px-3 py-2">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Phone (optional)</label>
            <input name="phone" value="{{ old('phone') }}" class="w-full rounded-lg border px-3 py-2">
        </div>
        <div class="flex items-end">
            <button class="rounded-lg bg-blue-700 px-4 py-2 font-medium text-white">Create organization</button>
        </div>
    </form>
</section>
@endsection
