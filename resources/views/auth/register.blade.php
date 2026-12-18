@extends('layouts.app')
@section('title', 'Daftar Akun')
@section('content')
<div class="row"><div class="col s12 m8 l6 offset-m2 offset-l3"><div class="card"><div class="card-content">
<span class="card-title">Buat Akun LMS</span>
<form method="POST" action="{{ route('web.register.store') }}">@csrf
<div class="input-field"><input id="name" name="name" value="{{ old('name') }}" maxlength="150" required><label for="name">Nama Lengkap</label>@error('name')<span class="red-text">{{ $message }}</span>@enderror</div>
<div class="input-field"><input id="email" type="email" name="email" value="{{ old('email') }}" required><label for="email">Email</label>@error('email')<span class="red-text">{{ $message }}</span>@enderror</div>
<div class="input-field"><input id="password" type="password" name="password" minlength="8" required><label for="password">Kata Sandi</label>@error('password')<span class="red-text">{{ $message }}</span>@enderror</div>
<div class="input-field"><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required><label for="password_confirmation">Konfirmasi Kata Sandi</label></div>
<button class="btn waves-effect waves-light" type="submit">Daftar</button>
</form><p>Sudah memiliki akun? <a href="{{ route('login') }}">Masuk</a></p>
</div></div></div></div>
@endsection
