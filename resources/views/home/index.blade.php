@extends('layouts.app')
@section('title', 'Perbandingan Harga Kos — Prediksi Harga Kos')
@section('content')
<h1>Perbandingan Harga Kos Surabaya &amp; Sekitarnya</h1>
<p class="muted">Harga aktual setiap kos dibandingkan dengan harga prediksi model regresi linear.
<span class="badge b-success">Underpriced</span> berarti harga di bawah prediksi (menarik untuk pencari),
<span class="badge b-danger">Overpriced</span> berarti di atas prediksi.</p>

<div class="notice">⚠️ <strong>Penting:</strong> model dilatih dari <strong>418 listing asli Mamikos Surabaya &amp; sekitarnya</strong> (29 Nov 2026).
Mencakup Surabaya Timur/Barat/Pusat/Selatan; Surabaya Utara, Sidoarjo, dan Gresik praktis tanpa data — angka prediksi adalah estimasi kasar, bukan patokan harga pasar sebenarnya. Ukuran kamar asli hanya untuk 40 listing; sisanya estimasi median per tipe kamar.</div>

@if($metric)
<p class="muted">Akurasi model: <strong>MAE data uji Rp{{ number_format($metric->test_mae, 0, ',', '.') }}</strong> ({{ $metric->n_test }} kos yang tidak dipakai melatih) &middot; MAE data latih Rp{{ number_format($metric->mae, 0, ',', '.') }} &middot; dilatih dari {{ $metric->n_samples }} kos ({{ $metric->trained_at->format('d M Y H:i') }}). MAE data uji adalah ukuran akurasi yang jujur; MAE data latih selalu lebih optimistis.</p>
@endif

<form method="GET" action="{{ route('home') }}" class="card filters" style="margin-bottom:16px">
<div><label for="area">Area</label>
<select name="area" id="area"><option value="">Semua area</option>
@foreach($areas as $a)<option value="{{ $a }}" @selected(($filters['area'] ?? '') === $a)>{{ $a }}</option>@endforeach
</select></div>
<div><label for="harga_min">Harga min (Rp)</label><input type="number" name="harga_min" id="harga_min" min="0" value="{{ $filters['harga_min'] ?? '' }}" placeholder="cth: 500000"></div>
<div><label for="harga_max">Harga maks (Rp)</label><input type="number" name="harga_max" id="harga_max" min="0" value="{{ $filters['harga_max'] ?? '' }}" placeholder="cth: 1500000"></div>
<div><label for="status">Status</label>
<select name="status" id="status"><option value="">Semua</option>
<option value="underpriced" @selected(($filters['status'] ?? '') === 'underpriced')>Underpriced</option>
<option value="wajar" @selected(($filters['status'] ?? '') === 'wajar')>Wajar</option>
<option value="overpriced" @selected(($filters['status'] ?? '') === 'overpriced')>Overpriced</option>
</select></div>
<div><label for="sort">Urutkan</label>
<select name="sort" id="sort">
<option value="terbaru" @selected(($filters['sort'] ?? 'terbaru') === 'terbaru')>Terbaru</option>
<option value="harga_asc" @selected(($filters['sort'] ?? '') === 'harga_asc')>Harga termurah</option>
<option value="harga_desc" @selected(($filters['sort'] ?? '') === 'harga_desc')>Harga termahal</option>
<option value="prediksi_asc" @selected(($filters['sort'] ?? '') === 'prediksi_asc')>Prediksi termurah</option>
<option value="prediksi_desc" @selected(($filters['sort'] ?? '') === 'prediksi_desc')>Prediksi termahal</option>
</select></div>
<div><button class="btn btn-primary" type="submit">Terapkan Filter</button></div>
</form>

<div class="kpi">
<div class="card"><div class="muted">Total kos</div><div class="v">{{ $counts['total'] }}</div></div>
<div class="card"><div class="muted">Underpriced</div><div class="v" style="color:var(--success)">{{ $counts['underpriced'] }}</div></div>
<div class="card"><div class="muted">Wajar</div><div class="v">{{ $counts['wajar'] }}</div></div>
<div class="card"><div class="muted">Overpriced</div><div class="v" style="color:var(--danger)">{{ $counts['overpriced'] }}</div></div>
</div>

@if($rows->isEmpty())
<div class="card"><p>Tidak ada kos yang cocok dengan filter. <a href="{{ route('home') }}">Reset filter</a></p></div>
@else
<div class="grid">
@foreach($rows as $row)
@php $kos = $row['kos']; $c = $row['compare']; @endphp
<div class="card">
<h3><a href="{{ route('kos.show', $kos) }}">{{ $kos->nama }}</a></h3>
<p class="muted">{{ $kos->area }} &middot; {{ $kos->tipe_kamar }} &middot; {{ $kos->luas_m2 !== null ? rtrim(rtrim(number_format($kos->luas_m2, 2), '0'), '.').' m²' : 'luas tidak tercantum' }}</p>
<p>Harga aktual: <span class="price">Rp{{ number_format($kos->harga_sewa, 0, ',', '.') }}/bln</span><br>
Harga prediksi: <span class="price">Rp{{ $row['predicted'] ? number_format($row['predicted'], 0, ',', '.') : '—' }}/bln</span></p>
@if($c)
<span class="badge {{ $c['status'] === 'underpriced' ? 'b-success' : ($c['status'] === 'overpriced' ? 'b-danger' : 'b-muted') }}">{{ $c['label'] }} ({{ $c['diff_pct'] > 0 ? '+' : '' }}{{ $c['diff_pct'] }}%)</span>
@endif
<p class="muted">{{ implode(' · ', $kos->facilityLabels()) ?: 'Tanpa fasilitas tambahan' }}</p>
<p class="muted">Pemilik: {{ $kos->owner->name }}</p>
</div>
@endforeach
</div>
@endif
@endsection
