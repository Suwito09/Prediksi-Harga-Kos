@extends('layouts.app')
@section('title', ($kos->exists ? 'Edit Kos' : 'Tambah Kos').' — Prediksi Harga Kos')
@section('content')
<h1>{{ $kos->exists ? 'Edit Kos: '.$kos->nama : 'Tambah Kos Baru' }}</h1>
<form method="POST" action="{{ $kos->exists ? route('kos.update', $kos) : route('kos.store') }}">
@csrf
@if($kos->exists)@method('PUT')@endif
<div class="form-row">
<div><label for="nama">Nama kos</label><input id="nama" name="nama" required maxlength="150" value="{{ old('nama', $kos->nama) }}"></div>
<div><label for="area">Area</label>
<select id="area" name="area" required>
@foreach($areas as $a)<option value="{{ $a }}" @selected(old('area', $kos->area) === $a)>{{ $a }}</option>@endforeach
</select></div>
<div><label for="tipe_kamar">Tipe kamar</label>
<select id="tipe_kamar" name="tipe_kamar" required>
@foreach($tipes as $t)<option value="{{ $t }}" @selected(old('tipe_kamar', $kos->tipe_kamar) === $t)>{{ $t }}</option>@endforeach
</select></div>
<div><label for="luas_m2">Luas kamar (m²) — opsional</label><input id="luas_m2" name="luas_m2" type="number" step="0.5" min="3" max="200" value="{{ old('luas_m2', $kos->luas_m2) }}"><p class="muted">Boleh dikosongkan bila tidak diketahui (di listing Mamikos ukuran hampir tidak pernah tercantum).</p></div>
<div><label for="harga_sewa">Harga sewa / bulan (Rp)</label><input id="harga_sewa" name="harga_sewa" type="number" min="100000" max="50000000" required value="{{ old('harga_sewa', $kos->harga_sewa) }}"></div>
<div><label for="alamat">Alamat (opsional)</label><input id="alamat" name="alamat" maxlength="255" value="{{ old('alamat', $kos->alamat) }}"></div>
</div>
<label>Fasilitas</label>
<div class="checks">
@foreach(\App\Models\Kos::FACILITIES as $f)
<label class="check"><input type="checkbox" name="{{ $f }}" value="1" @checked(old($f, $kos->{$f} ?? false))> {{ \App\Models\Kos::FACILITY_LABELS[$f] }}</label>
@endforeach
</div>
<label for="deskripsi">Deskripsi (opsional)</label>
<textarea id="deskripsi" name="deskripsi" rows="3" maxlength="2000">{{ old('deskripsi', $kos->deskripsi) }}</textarea>
<div style="margin-top:16px;display:flex;gap:8px">
<button class="btn btn-primary" type="submit">{{ $kos->exists ? 'Simpan Perubahan' : 'Tambah Kos' }}</button>
<a class="btn btn-secondary" href="{{ route('kos.manage') }}">Batal</a>
</div>
</form>
@endsection
