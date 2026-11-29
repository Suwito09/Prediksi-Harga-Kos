@extends('layouts.app')
@section('title', 'Prediksi Harga Kos — Prediksi Harga Kos')
@section('content')
<h1>Prediksi Harga Kos</h1>
<p class="muted">Masukkan area, tipe kamar, luas kamar, dan fasilitas — model regresi linear akan memperkirakan harga sewa bulanan yang wajar beserta rentangnya.</p>
<div class="notice">⚠️ Model dilatih dari <strong>178 listing asli Mamikos Surabaya</strong> (29 Nov 2026). Ukuran kamar asli hanya untuk <strong>40 listing</strong> (halaman detail); 138 sisanya memakai <strong>estimasi median per tipe kamar</strong> — jadi sinyal luas di model ini lemah dan hasilnya tetap estimasi kasar, bukan harga pasar pasti.</div>

<form method="POST" action="{{ route('prediksi.predict') }}" class="card" style="margin-bottom:16px">
@csrf
<div class="form-row">
<div><label for="area">Area</label>
<select id="area" name="area" required>
@foreach($areas as $a)<option value="{{ $a }}" @selected(old('area', $input['area'] ?? '') === $a)>{{ $a }}</option>@endforeach
</select></div>
<div><label for="tipe_kamar">Tipe kamar</label>
<select id="tipe_kamar" name="tipe_kamar" required>
@foreach(\App\Models\Kos::TIPE_KAMAR as $t)<option value="{{ $t }}" @selected(old('tipe_kamar', $input['tipe_kamar'] ?? 'Standar') === $t)>{{ $t }}</option>@endforeach
</select></div>
<div><label for="luas_m2">Luas kamar (m²)</label><input id="luas_m2" name="luas_m2" type="number" step="0.5" min="3" max="200" required placeholder="contoh: 3 × 3 m = 9" value="{{ old('luas_m2', $input['luas_m2'] ?? '') }}"></div>
</div>
<label>Fasilitas (yang dipakai model)</label>
<div class="checks">
@foreach(\App\Services\PriceModel::MODEL_FACILITIES as $f)
<label class="check"><input type="checkbox" name="{{ $f }}" value="1" @checked(old($f, $input[$f] ?? false))> {{ \App\Models\Kos::FACILITY_LABELS[$f] }}</label>
@endforeach
</div>
<p class="muted">Parkir, dapur, dan laundry tidak ditanyakan: parkir/dapur konstan (ada di semua 40 sampel detail) dan laundry hanya diketahui untuk 40 listing, jadi model tidak memakainya.</p>
<div style="margin-top:16px"><button class="btn btn-primary" type="submit">Prediksi Harga</button></div>
</form>

@if($result)
<div class="card">
<h2>Hasil Prediksi</h2>
<p>Perkiraan harga: <span class="price" style="font-size:24px">Rp{{ number_format($result['predicted'], 0, ',', '.') }}/bulan</span></p>
<p>Rentang wajar (±15%): <strong>Rp{{ number_format($result['min'], 0, ',', '.') }} – Rp{{ number_format($result['max'], 0, ',', '.') }}</strong></p>
<h3>Faktor yang paling menaikkan harga</h3>
@if($result['contributions'])
<table>
<thead><tr><th>Faktor</th><th class="num">Kontribusi (Rp)</th></tr></thead>
<tbody>
@foreach($result['contributions'] as $c)
<tr><td>{{ $c['label'] }}</td><td class="num">{{ $c['value'] >= 0 ? '+' : '' }}Rp{{ number_format($c['value'], 0, ',', '.') }}</td></tr>
@endforeach
</tbody>
</table>
@else<p class="muted">Tidak ada faktor penambah dari input ini.</p>@endif
@auth<p class="muted">Prediksi ini tersimpan di <a href="{{ route('prediksi.history') }}">riwayat prediksi</a> Anda.</p>
@else<p class="muted"><a href="{{ route('login') }}">Masuk</a> agar prediksi tersimpan di riwayat Anda.</p>@endauth
</div>
@endif
@endsection
