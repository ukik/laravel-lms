<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'LMS') · {{ config('app.name', 'LMS') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800">
    @auth
        <header class="bg-slate-900 text-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4">
                <a href="{{ route('web.dashboard') }}" class="text-lg font-bold">{{ config('app.name', 'LMS') }}</a>
                <div class="flex items-center gap-4 text-sm">
                    <span>{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('web.logout') }}">
                        @csrf
                        <button class="rounded bg-slate-700 px-3 py-2 hover:bg-slate-600">Logout</button>
                    </form>
                </div>
            </div>
        </header>
        <nav class="border-b bg-white">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-5 px-5 py-3 text-sm">
                <a href="{{ route('web.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
                <a href="{{ route('web.organizations.index') }}" class="hover:text-blue-700">Organizations</a>
                @if (request()->routeIs('web.dashboard') || session()->has('active_organization_id'))
                    <a href="{{ route('web.courses.index') }}" class="hover:text-blue-700">Courses</a>
                    <a href="{{ route('web.billing.index') }}" class="hover:text-blue-700">Billing</a>
                @endif
            </div>
        </nav>
    @endauth

    <main class="mx-auto max-w-7xl px-5 py-8">
        @if (session('success'))
            <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>
        @endif
        @if (session('warning'))
            <div class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-amber-800">{{ session('warning') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
