@extends('layouts.app')
@section('title', 'Lupa Kata Sandi')
@section('content')
<div class="row"><div class="col s12 m8 l6 offset-m2 offset-l3"><div class="card"><div class="card-content">
<span class="card-title">Reset Kata Sandi</span><p class="grey-text">Masukkan email akun. Jika terdaftar, tautan reset akan dikirim ke email tersebut.</p>
<form method="POST" action="{{ route('password.email') }}">@csrf
<div class="input-field"><input id="email" type="email" name="email" value="{{ old('email') }}" required><label for="email">Email</label>@error('email')<span class="red-text">{{ $message }}</span>@enderror</div>
<button class="btn" type="submit">Kirim Tautan Reset</button>
</form><p><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
</div></div></div></div>
@endsection
