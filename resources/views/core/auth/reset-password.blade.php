@extends('layouts.app')
@section('title', 'Atur Ulang Kata Sandi')
@section('content')
<div class="row"><div class="col s12 m8 l6 offset-m2 offset-l3"><div class="card"><div class="card-content">
<span class="card-title">Atur Ulang Kata Sandi</span>
<form method="POST" action="{{ route('password.update') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<div class="input-field"><input id="email" type="email" name="email" value="{{ old('email', $email) }}" required><label for="email" class="active">Email</label>@error('email')<span class="red-text">{{ $message }}</span>@enderror</div>
<div class="input-field"><input id="password" type="password" name="password" minlength="8" required><label for="password">Kata Sandi Baru</label>@error('password')<span class="red-text">{{ $message }}</span>@enderror</div>
<div class="input-field"><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required><label for="password_confirmation">Konfirmasi Kata Sandi</label></div>
<button class="btn" type="submit">Simpan Kata Sandi Baru</button>
</form>
</div></div></div></div>
@endsection
