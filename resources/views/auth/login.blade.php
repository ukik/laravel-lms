@extends('layouts.app')

@section('title', 'Login')

@section('content')
<div class="mx-auto mt-12 max-w-md rounded-xl bg-white p-8 shadow-sm">
    <h1 class="mb-2 text-2xl font-bold">Sign in</h1>
    <p class="mb-6 text-sm text-slate-500">Sign in to manage your learning organization.</p>
    <form method="POST" action="{{ route('web.login.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="mb-1 block text-sm font-medium" for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium" for="password">Password</label>
            <input id="password" name="password" type="password" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" value="1"> Remember me
        </label>
        <button class="w-full rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white hover:bg-blue-800">Login</button>
    </form>
</div>
@endsection
