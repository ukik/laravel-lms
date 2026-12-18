@extends('layouts.app')

@section('title', 'Billing')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold">Billing & Subscription</h1>
    <p class="mt-1 text-sm text-slate-500">{{ $organization->name }}</p>
</div>

<section class="mb-6 rounded-xl border bg-white p-5 shadow-sm">
    <h2 class="mb-3 text-lg font-semibold">Current subscription</h2>
    @if ($subscription)
        <div class="grid gap-3 sm:grid-cols-3">
            <div><p class="text-xs text-slate-500">Plan</p><p class="font-semibold">{{ $subscription->plan?->name ?? '-' }}</p></div>
            <div><p class="text-xs text-slate-500">Status</p><p class="font-semibold">{{ $subscription->effective_status }}</p></div>
            <div><p class="text-xs text-slate-500">Ends at</p><p class="font-semibold">{{ $subscription->ends_at?->format('d M Y H:i') ?? '-' }}</p></div>
        </div>
    @else
        <p class="text-sm text-slate-500">No subscription has been activated.</p>
    @endif
</section>

<section class="mb-8">
    <h2 class="mb-3 text-lg font-semibold">Available plans</h2>
    <div class="grid gap-4 md:grid-cols-3">
        @forelse ($plans as $plan)
            <article class="rounded-xl border bg-white p-5 shadow-sm">
                <h3 class="font-semibold">{{ $plan->name }}</h3>
                <p class="mt-2 text-2xl font-bold">{{ $plan->currency }} {{ number_format((float) $plan->price, 0, ',', '.') }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $plan->billing_interval_days }} days</p>
                <p class="mt-4 text-xs text-slate-500">To purchase or change a plan, use the checkout endpoint currently available in the LMS API.</p>
            </article>
        @empty
            <p class="text-sm text-slate-500">No active plans are available.</p>
        @endforelse
    </div>
</section>

<div class="grid gap-6 lg:grid-cols-2">
    <section class="rounded-xl border bg-white p-5 shadow-sm">
        <h2 class="mb-3 text-lg font-semibold">Orders</h2>
        @forelse ($orders as $order)
            <div class="border-b py-3 last:border-0">
                <div class="flex justify-between gap-3"><span class="font-medium">{{ $order->order_number }}</span><span class="text-xs font-semibold">{{ $order->effective_status }}</span></div>
                <p class="mt-1 text-sm text-slate-500">{{ $order->currency }} {{ number_format((float) $order->total, 2) }}</p>
            </div>
        @empty
            <p class="text-sm text-slate-500">No orders yet.</p>
        @endforelse
        <div class="mt-3">{{ $orders->links() }}</div>
    </section>
    <section class="rounded-xl border bg-white p-5 shadow-sm">
        <h2 class="mb-3 text-lg font-semibold">Invoices</h2>
        @forelse ($invoices as $invoice)
            <div class="border-b py-3 last:border-0">
                <div class="flex justify-between gap-3"><span class="font-medium">{{ $invoice->invoice_number }}</span><span class="text-xs font-semibold">{{ $invoice->effective_status }}</span></div>
                <p class="mt-1 text-sm text-slate-500">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</p>
            </div>
        @empty
            <p class="text-sm text-slate-500">No invoices yet.</p>
        @endforelse
        <div class="mt-3">{{ $invoices->links() }}</div>
    </section>
</div>
@endsection
