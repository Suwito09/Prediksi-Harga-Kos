<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Kos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KosController extends Controller
{
    private function authorizeKos(Kos $kos): void
    {
        $user = auth()->user();
        if ($user->isAdmin()) return;
        if ($kos->user_id !== $user->id) abort(403, 'Anda hanya boleh mengelola kos milik sendiri.');
    }

    private function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'area' => ['required', 'in:'.implode(',', Kos::AREAS)],
            'tipe_kamar' => ['required', 'in:'.implode(',', Kos::TIPE_KAMAR)],
            'luas_m2' => ['nullable', 'numeric', 'min:3', 'max:200'],
            'harga_sewa' => ['required', 'integer', 'min:100000', 'max:50000000'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function facilityInput(Request $request): array
    {
        $out = [];
        foreach (Kos::FACILITIES as $f) $out[$f] = $request->boolean($f);
        return $out;
    }

    /** Daftar kos yang dikelola: pemilik melihat miliknya, admin melihat semua. */
    public function index()
    {
        $user = auth()->user();
        $query = Kos::with('owner')->orderByDesc('created_at');
        if (! $user->isAdmin()) $query->where('user_id', $user->id);
        return view('kos.manage', ['kosList' => $query->paginate(15)]);
    }

    public function create()
    {
        return view('kos.form', ['kos' => new Kos, 'areas' => Kos::AREAS, 'tipes' => Kos::TIPE_KAMAR]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $kos = DB::transaction(function () use ($request, $data) {
            $kos = Kos::create(array_merge($data, $this->facilityInput($request), [
                'user_id' => auth()->id(),
            ]));
            AuditLog::record(auth()->user(), 'kos.create', $kos, null, $kos->only(['nama', 'area', 'harga_sewa']));
            return $kos;
        });
        return redirect()->route('kos.manage')->with('status', 'Kos "'.$kos->nama.'" berhasil ditambahkan.');
    }

    public function edit(Kos $kos)
    {
        $this->authorizeKos($kos);
        return view('kos.form', ['kos' => $kos, 'areas' => Kos::AREAS, 'tipes' => Kos::TIPE_KAMAR]);
    }

    public function update(Request $request, Kos $kos)
    {
        $this->authorizeKos($kos);
        $data = $request->validate($this->rules());
        $before = $kos->only(['nama', 'area', 'harga_sewa']);
        DB::transaction(function () use ($request, $kos, $data) {
            $kos->update(array_merge($data, $this->facilityInput($request)));
            AuditLog::record(auth()->user(), 'kos.update', $kos, null, $kos->only(['nama', 'area', 'harga_sewa']));
        });
        return redirect()->route('kos.manage')->with('status', 'Kos "'.$kos->nama.'" berhasil diperbarui.');
    }

    public function destroy(Kos $kos)
    {
        $this->authorizeKos($kos);
        $nama = $kos->nama;
        DB::transaction(function () use ($kos) {
            AuditLog::record(auth()->user(), 'kos.delete', $kos, $kos->only(['nama', 'area', 'harga_sewa']));
            $kos->delete();
        });
        return redirect()->route('kos.manage')->with('status', 'Kos "'.$nama.'" berhasil dihapus.');
    }
}
