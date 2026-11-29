@extends('layouts.app')
@section('title', $kos->nama.' — Prediksi Harga Kos')
@section('content')
<h1>{{ $kos->nama }}</h1>
<p class="muted">{{ $kos->area }} &middot; {{ $kos->tipe_kamar }} &middot; {{ $kos->luas_m2 !== null ? rtrim(rtrim(number_format($kos->luas_m2, 2), '0'), '.').' m²' : 'luas tidak tercantum' }} &middot; Pemilik: {{ $kos->owner->name }}</p>
@if($kos->alamat)<p>{{ $kos->alamat }}</p>@endif
@if($kos->deskripsi)<p>{{ $kos->deskripsi }}</p>@endif

<div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(300px,1fr))">
<div class="card">
<h2>Harga</h2>
<p>Harga aktual: <span class="price">Rp{{ number_format($kos->harga_sewa, 0, ',', '.') }}/bulan</span></p>
<p>Harga prediksi model: <span class="price">Rp{{ $predicted ? number_format($predicted, 0, ',', '.') : '—' }}/bulan</span></p>
@if($compare)
<span class="badge {{ $compare['status'] === 'underpriced' ? 'b-success' : ($compare['status'] === 'overpriced' ? 'b-danger' : 'b-muted') }}">{{ $compare['label'] }} ({{ $compare['diff_pct'] > 0 ? '+' : '' }}{{ $compare['diff_pct'] }}%)</span>
@endif
<p class="muted">Prediksi dari 178 listing asli Mamikos Surabaya (29 Nov 2026) — sampel kecil, estimasi kasar.</p>
</div>
<div class="card">
<h2>Fasilitas</h2>
@if($kos->facilityLabels())
<ul>@foreach($kos->facilityLabels() as $f)<li>{{ $f }}</li>@endforeach</ul>
@else<p class="muted">Tanpa fasilitas tambahan.</p>@endif
@auth
<form method="POST" action="{{ route('favorit.toggle', $kos) }}">@csrf
<button class="btn {{ $isFavorite ? 'btn-secondary' : 'btn-primary' }}" type="submit">{{ $isFavorite ? '★ Hapus dari Favorit' : '☆ Simpan ke Favorit' }}</button>
</form>
@endauth
</div>
</div>
<p style="margin-top:16px"><a href="{{ route('home') }}">&larr; Kembali ke daftar kos</a></p>
@endsection
