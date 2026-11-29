@extends('layouts.app')
@section('title', 'Riwayat Prediksi — Prediksi Harga Kos')
@section('content')
<h1>Riwayat Prediksi Saya</h1>
@if($predictions->isEmpty())
<div class="card"><p>Belum ada riwayat prediksi. <a href="{{ route('prediksi.form') }}">Buat prediksi pertama</a>.</p></div>
@else
<div class="table-wrap"><table>
<thead><tr><th>Waktu</th><th>Area</th><th>Tipe</th><th>Fasilitas</th><th class="num">Prediksi</th><th class="num">Rentang wajar</th></tr></thead>
<tbody>
@foreach($predictions as $p)
<tr>
<td>{{ $p->created_at->format('d M Y H:i') }}</td>
<td>{{ $p->area }}</td>
<td>{{ $p->tipe_kamar }}</td>
<td>{{ collect(\App\Services\PriceModel::MODEL_FACILITIES)->filter(fn ($f) => $p->{$f})->map(fn ($f) => \App\Models\Kos::FACILITY_LABELS[$f])->implode(', ') ?: '—' }}</td>
<td class="num">Rp{{ number_format($p->predicted_price, 0, ',', '.') }}</td>
<td class="num">Rp{{ number_format($p->min_price, 0, ',', '.') }} – {{ number_format($p->max_price, 0, ',', '.') }}</td>
</tr>
@endforeach
</tbody>
</table></div>
{{ $predictions->links() }}
@endif
@endsection
