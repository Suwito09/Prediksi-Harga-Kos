@extends('layouts.app')
@section('title', 'Verifikasi Email — Prediksi Harga Kos')
@section('content')
<h1>Verifikasi Email Anda</h1>
<div class="card" style="max-width:560px">
<p>Sebelum lanjut, verifikasi alamat email Anda dengan mengklik link yang dikirim ke email Anda.</p>
<p class="muted">Mail driver proyek ini adalah <code>log</code>: link verifikasi tercatat di <code>storage/logs/laravel.log</code> di server.</p>
@if(auth()->user()->hasVerifiedEmail())
<p><strong>Email sudah terverifikasi.</strong></p>
<a class="btn btn-primary" href="/">Ke Beranda</a>
@else
<form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn btn-primary" type="submit">Kirim Ulang Link Verifikasi</button></form>
@endif
</div>
@endsection
