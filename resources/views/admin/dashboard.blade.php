@extends('layouts.app')
@section('title', 'Admin — Prediksi Harga Kos')
@section('content')
<h1>Dashboard Admin</h1>
<div class="kpi">
<div class="card"><div class="muted">Total kos</div><div class="v">{{ $counts['kos'] }}</div></div>
<div class="card"><div class="muted">Pengguna</div><div class="v">{{ $counts['users'] }}</div></div>
<div class="card"><div class="muted">Prediksi dibuat</div><div class="v">{{ $counts['predictions'] }}</div></div>
</div>

<div class="card" style="margin-bottom:16px">
<h2>Akurasi Model</h2>
@if($metric)
<p>MAE data uji: <strong>Rp{{ number_format($metric->test_mae, 0, ',', '.') }}</strong> ({{ $metric->n_test }} kos) &middot; MAE data latih: <strong>Rp{{ number_format($metric->mae, 0, ',', '.') }}</strong> ({{ $metric->n_train }} kos) &middot; RMSE uji: <strong>Rp{{ number_format($metric->test_rmse, 0, ',', '.') }}</strong><br>
<span class="muted">Dilatih dari {{ $metric->n_samples }} kos pada {{ $metric->trained_at->format('d M Y H:i') }} (split 80% latih / 20% uji, deterministik berdasarkan hash nama). MAE data uji = rata-rata selisih absolut prediksi vs harga aktual pada kos yang TIDAK dipakai melatih — ukuran akurasi yang jujur. MAE data latih selalu lebih optimistis.</span></p>
@else<p class="muted">Model belum dilatih.</p>@endif
<form method="POST" action="{{ route('admin.retrain') }}">@csrf<button class="btn btn-primary" type="submit">Latih Ulang Model dari Data Seed</button></form>
<p class="muted">Retrain menghitung ulang koefisien regresi dari semua kos di database (data seed) dan menyimpan metrik terbaru.</p>
</div>

<div class="card" style="margin-bottom:16px">
<h2>Koefisien Model</h2>
@if($coefficients->isEmpty())<p class="muted">Belum ada koefisien.</p>
@else
<div class="table-wrap"><table>
<thead><tr><th>Fitur</th><th class="num">Koefisien (Rp)</th></tr></thead>
<tbody>
@foreach($coefficients as $c)
<tr><td>{{ \App\Services\PriceModel::featureLabel($c->feature) }} <span class="muted">({{ $c->feature }})</span></td><td class="num">{{ $c->coefficient >= 0 ? '+' : '' }}{{ number_format($c->coefficient, 0, ',', '.') }}</td></tr>
@endforeach
</tbody>
</table></div>
@endif
</div>

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
<a class="btn btn-secondary" href="{{ route('admin.kos') }}">Kelola Semua Kos</a>
<a class="btn btn-secondary" href="{{ route('admin.audit') }}">Lihat Audit Log</a>
</div>

<div class="card">
<h2>Aktivitas Terakhir</h2>
@if($logs->isEmpty())<p class="muted">Belum ada aktivitas tercatat.</p>
@else
<div class="table-wrap"><table>
<thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th></tr></thead>
<tbody>
@foreach($logs as $log)
<tr><td>{{ $log->created_at->format('d M Y H:i') }}</td><td>{{ $log->user?->name ?? '—' }}</td><td>{{ $log->action }}</td><td>{{ $log->object_type ?? '—' }} #{{ $log->object_id ?? '—' }}</td></tr>
@endforeach
</tbody>
</table></div>
@endif
</div>
@endsection
