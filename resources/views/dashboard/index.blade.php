@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <p class="text-sm text-slate-500">Active organization</p>
        <h1 class="text-2xl font-bold">{{ $organization->name }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $organization->slug }}</p>
    </div>
    <a href="{{ route('web.organizations.index') }}" class="rounded-lg border bg-white px-4 py-2 text-sm font-medium">Switch organization</a>
</div>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <section class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-500">Courses available to you</p>
        <p class="mt-2 text-3xl font-bold">{{ $courses }}</p>
    </section>
    <section class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-500">Subscription</p>
        <p class="mt-2 text-xl font-bold">{{ $subscription?->effective_status ?? 'NONE' }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $subscription?->plan?->name ?? 'No active plan' }}</p>
    </section>
    <section class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-500">Your role</p>
        <p class="mt-2 text-xl font-bold">{{ auth()->user()->organizations()->whereKey($organization->id)->first()?->pivot?->role ?? '-' }}</p>
    </section>
</div>

<div class="mt-8 grid gap-6 lg:grid-cols-2">
    <section class="rounded-xl bg-white p-5 shadow-sm">
        <h2 class="mb-4 text-lg font-semibold">Latest announcements</h2>
        @forelse ($announcements as $announcement)
            <article class="border-b py-3 last:border-0">
                <h3 class="font-medium">{{ $announcement->title }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ $announcement->created_at?->format('d M Y H:i') }}</p>
            </article>
        @empty
            <p class="text-sm text-slate-500">No announcements yet.</p>
        @endforelse
    </section>
    <section class="rounded-xl bg-white p-5 shadow-sm">
        <h2 class="mb-4 text-lg font-semibold">Your latest orders</h2>
        @forelse ($orders as $order)
            <article class="flex items-center justify-between border-b py-3 last:border-0">
                <div>
                    <p class="font-medium">{{ $order->order_number }}</p>
                    <p class="text-xs text-slate-500">{{ $order->created_at?->format('d M Y H:i') }}</p>
                </div>
                <span class="text-sm font-semibold">{{ $order->effective_status }}</span>
            </article>
        @empty
            <p class="text-sm text-slate-500">No orders yet.</p>
        @endforelse
    </section>
</div>
@endsection
