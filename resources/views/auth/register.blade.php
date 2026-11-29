@extends('layouts.app')
@section('title', 'Daftar — Prediksi Harga Kos')
@section('content')
<h1>Daftar Akun</h1>
<form method="POST" action="{{ route('register') }}" class="card" style="max-width:480px">
@csrf
<label for="name">Nama</label>
<input id="name" name="name" required maxlength="100" value="{{ old('name') }}">
<label for="email">Email</label>
<input id="email" name="email" type="email" required value="{{ old('email') }}">
<label for="password">Password (min. 8 karakter)</label>
<input id="password" name="password" type="password" required>
<label for="password_confirmation">Konfirmasi password</label>
<input id="password_confirmation" name="password_confirmation" type="password" required>
<label for="role">Daftar sebagai</label>
<select id="role" name="role" required>
<option value="pencari" @selected(old('role', 'pencari') === 'pencari')>Pencari kos</option>
<option value="pemilik" @selected(old('role') === 'pemilik')>Pemilik kos</option>
</select>
<p class="muted">Setelah mendaftar, link verifikasi email dikirim via mail driver <code>log</code> — link muncul di <code>storage/logs/laravel.log</code>.</p>
<div style="margin-top:16px"><button class="btn btn-primary" type="submit">Daftar</button></div>
<p class="muted">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
</form>
@endsection
