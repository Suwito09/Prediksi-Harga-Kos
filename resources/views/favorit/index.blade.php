@extends('layouts.app')
@section('title', 'Kos Favorit — Prediksi Harga Kos')
@section('content')
<h1>Kos Favorit Saya</h1>
@if($favorites->isEmpty())
<div class="card"><p>Belum ada kos favorit. Jelajahi <a href="{{ route('home') }}">daftar kos</a> dan simpan yang menarik.</p></div>
@else
<div class="grid">
@foreach($favorites as $fav)
@php $kos = $fav->kos; @endphp
@if($kos)
<div class="card">
<h3><a href="{{ route('kos.show', $kos) }}">{{ $kos->nama }}</a></h3>
<p class="muted">{{ $kos->area }} &middot; {{ $kos->tipe_kamar }} &middot; {{ $kos->luas_m2 !== null ? rtrim(rtrim(number_format($kos->luas_m2, 2), '0'), '.').' m²' : 'luas tidak tercantum' }}</p>
<p>Harga: <span class="price">Rp{{ number_format($kos->harga_sewa, 0, ',', '.') }}/bln</span></p>
<p class="muted">Disimpan {{ $fav->created_at->format('d M Y H:i') }}</p>
<form method="POST" action="{{ route('favorit.toggle', $kos) }}">@csrf<button class="btn btn-secondary btn-sm" type="submit">Hapus dari Favorit</button></form>
</div>
@endif
@endforeach
</div>
{{ $favorites->links() }}
@endif
@endsection
