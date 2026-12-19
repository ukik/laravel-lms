@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="row" style="margin-top:5vh"><div class="col s12 m8 l5 offset-m2 offset-l3">
    <div class="card"><div class="card-content">
        <h4 class="center-align">Masuk ke LMS</h4>
        <p class="center-align grey-text">Kelola organisasi pembelajaran Anda.</p>
        <form method="POST" action="{{ route('web.login.store') }}">@csrf
            <div class="input-field"><i class="material-icons prefix">email</i><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus><label for="email">Email</label></div>
            <div class="input-field"><i class="material-icons prefix">lock</i><input id="password" name="password" type="password" required><label for="password">Password</label></div>
            <p><label><input type="checkbox" name="remember" value="1"><span>Ingat saya</span></label></p>
            <button class="btn waves-effect waves-light full-width" style="width:100%">Login<i class="material-icons right">login</i></button>
        </form>
<p><a href="{{ route('password.request') }}">Lupa kata sandi?</a></p>
<p>Belum memiliki akun? <a href="{{ route('web.register') }}">Daftar sekarang</a></p>
    </div></div>
</div></div>
@endsection