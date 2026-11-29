@extends('layouts.app')
@section('title', 'Masuk — Prediksi Harga Kos')
@section('content')
<h1>Masuk</h1>
<form method="POST" action="{{ route('login') }}" class="card" style="max-width:480px">
@csrf
<label for="email">Email</label>
<input id="email" name="email" type="email" required value="{{ old('email') }}">
<label for="password">Password</label>
<input id="password" name="password" type="password" required>
<label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
<div style="margin-top:16px"><button class="btn btn-primary" type="submit">Masuk</button></div>
<p class="muted">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
<p class="muted">Akun demo — admin@demo.local / pemilik@demo.local / pencari@demo.local, password: demo1234.</p>
</form>
@endsection
