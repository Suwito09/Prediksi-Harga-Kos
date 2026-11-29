@extends('layouts.app')
@section('title', 'Audit Log — Prediksi Harga Kos')
@section('content')
<h1>Audit Log</h1>
<p><a href="{{ route('admin.dashboard') }}">&larr; Kembali ke dashboard admin</a></p>
<p class="muted">Log append-only: siapa, aksi apa, kapan. Tidak ada fitur edit/hapus log.</p>
<div class="table-wrap"><table>
<thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>Hasil</th><th>IP</th></tr></thead>
<tbody>
@foreach($logs as $log)
<tr>
<td>{{ $log->created_at->format('d M Y H:i:s') }}</td>
<td>{{ $log->user?->name ?? '—' }} <span class="muted">{{ $log->user?->email }}</span></td>
<td>{{ $log->action }}</td>
<td>{{ $log->object_type ?? '—' }} #{{ $log->object_id ?? '—' }}</td>
<td>{{ $log->result }}</td>
<td>{{ $log->ip ?? '—' }}</td>
</tr>
@endforeach
</tbody>
</table></div>
{{ $logs->links() }}
@endsection
