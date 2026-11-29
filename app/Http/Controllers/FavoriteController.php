<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Favorite;
use App\Models\Kos;
use Illuminate\Support\Facades\DB;

class FavoriteController extends Controller
{
    public function index()
    {
        $favorites = auth()->user()->favorites()->with('kos.owner')->orderByDesc('created_at')->paginate(15);
        return view('favorit.index', compact('favorites'));
    }

    public function toggle(Kos $kos)
    {
        $existing = Favorite::where('user_id', auth()->id())->where('kos_id', $kos->id)->first();
        DB::transaction(function () use ($existing, $kos) {
            if ($existing) {
                $existing->delete();
                AuditLog::record(auth()->user(), 'favorite.remove', $kos);
            } else {
                $fav = Favorite::create(['user_id' => auth()->id(), 'kos_id' => $kos->id]);
                AuditLog::record(auth()->user(), 'favorite.add', $kos);
            }
        });
        return back()->with('status', $existing ? 'Kos dihapus dari favorit.' : 'Kos disimpan ke favorit.');
    }
}
