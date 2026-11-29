@extends('layouts.app')
@section('title', 'Kelola Kos — Prediksi Harga Kos')
@section('content')
<h1>Kelola Kos</h1>
<p><a class="btn btn-primary" href="{{ route('kos.create') }}">+ Tambah Kos</a></p>
@if($kosList->isEmpty())
<div class="card"><p>Belum ada kos. Tambahkan kos pertama Anda.</p></div>
@else
<div class="table-wrap"><table>
<thead><tr><th>Nama</th><th>Area</th><th>Tipe</th><th>Luas</th><th class="num">Harga/bln</th><th>Pemilik</th><th>Aksi</th></tr></thead>
<tbody>
@foreach($kosList as $kos)
<tr>
<td><a href="{{ route('kos.show', $kos) }}">{{ $kos->nama }}</a></td>
<td>{{ $kos->area }}</td>
<td>{{ $kos->tipe_kamar }}</td>
<td>{{ $kos->luas_m2 !== null ? rtrim(rtrim(number_format($kos->luas_m2, 2), '0'), '.').' m²' : '—' }}</td>
<td class="num">Rp{{ number_format($kos->harga_sewa, 0, ',', '.') }}</td>
<td>{{ $kos->owner->name }}</td>
<td style="white-space:nowrap">
<a class="btn btn-secondary btn-sm" href="{{ route('kos.edit', $kos) }}">Edit</a>
<form method="POST" action="{{ route('kos.destroy', $kos) }}" style="display:inline" onsubmit="return confirm('Hapus kos {{ $kos->nama }}?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">Hapus</button></form>
</td>
</tr>
@endforeach
</tbody>
</table></div>
{{ $kosList->links() }}
@endif
@endsection
