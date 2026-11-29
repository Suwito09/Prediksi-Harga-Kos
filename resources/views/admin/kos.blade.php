@extends('layouts.app')
@section('title', 'Semua Kos (Admin) — Prediksi Harga Kos')
@section('content')
<h1>Semua Kos</h1>
<p><a href="{{ route('admin.dashboard') }}">&larr; Kembali ke dashboard admin</a></p>
<div class="table-wrap"><table>
<thead><tr><th>Nama</th><th>Area</th><th>Tipe</th><th class="num">Harga/bln</th><th>Pemilik</th><th>Aksi</th></tr></thead>
<tbody>
@foreach($kosList as $kos)
<tr>
<td><a href="{{ route('kos.show', $kos) }}">{{ $kos->nama }}</a></td>
<td>{{ $kos->area }}</td>
<td>{{ $kos->tipe_kamar }}</td>
<td class="num">Rp{{ number_format($kos->harga_sewa, 0, ',', '.') }}</td>
<td>{{ $kos->owner->name }} ({{ $kos->owner->email }})</td>
<td><a class="btn btn-secondary btn-sm" href="{{ route('kos.edit', $kos) }}">Edit</a></td>
</tr>
@endforeach
</tbody>
</table></div>
{{ $kosList->links() }}
@endsection
