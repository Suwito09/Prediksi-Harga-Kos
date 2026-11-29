<?php

namespace App\Http\Controllers;

use App\Models\Kos;
use App\Services\PriceModel;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Dashboard perbandingan: harga aktual vs harga prediksi model,
     * dengan filter area, rentang harga, status, dan sorting.
     */
    public function index(Request $request)
    {
        $request->validate([
            'area' => ['nullable', 'in:'.implode(',', Kos::AREAS)],
            'harga_min' => ['nullable', 'integer', 'min:0'],
            'harga_max' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'in:underpriced,wajar,overpriced'],
            'sort' => ['nullable', 'in:harga_asc,harga_desc,prediksi_asc,prediksi_desc,terbaru'],
        ]);

        $query = Kos::with('owner')->orderByDesc('created_at');
        if ($request->filled('area')) $query->where('area', $request->area);
        if ($request->filled('harga_min')) $query->where('harga_sewa', '>=', (int) $request->harga_min);
        if ($request->filled('harga_max')) $query->where('harga_sewa', '<=', (int) $request->harga_max);

        $kos = $query->get();

        $coefficients = PriceModel::isTrained() ? PriceModel::loadCoefficients() : null;
        $rows = $kos->map(function (Kos $k) use ($coefficients) {
            $predicted = $coefficients ? PriceModel::predict($k->toFeatures(), $coefficients)['predicted'] : null;
            $compare = $predicted ? PriceModel::compare($k->harga_sewa, $predicted) : null;
            return ['kos' => $k, 'predicted' => $predicted, 'compare' => $compare];
        });

        if ($request->filled('status')) {
            $rows = $rows->filter(fn ($r) => $r['compare'] && $r['compare']['status'] === $request->status);
        }
        $sort = $request->input('sort', 'terbaru');
        $rows = match ($sort) {
            'harga_asc' => $rows->sortBy(fn ($r) => $r['kos']->harga_sewa),
            'harga_desc' => $rows->sortByDesc(fn ($r) => $r['kos']->harga_sewa),
            'prediksi_asc' => $rows->sortBy(fn ($r) => $r['predicted'] ?? 0),
            'prediksi_desc' => $rows->sortByDesc(fn ($r) => $r['predicted'] ?? 0),
            default => $rows,
        };

        $counts = [
            'total' => $rows->count(),
            'underpriced' => $rows->where('compare.status', 'underpriced')->count(),
            'wajar' => $rows->where('compare.status', 'wajar')->count(),
            'overpriced' => $rows->where('compare.status', 'overpriced')->count(),
        ];

        return view('home.index', [
            'rows' => $rows->values(),
            'counts' => $counts,
            'areas' => Kos::AREAS,
            'filters' => $request->only(['area', 'harga_min', 'harga_max', 'status', 'sort']),
            'metric' => PriceModel::latestMetric(),
        ]);
    }

    public function show(Kos $kos)
    {
        $predicted = null;
        $compare = null;
        if (PriceModel::isTrained()) {
            $predicted = PriceModel::predict($kos->toFeatures())['predicted'];
            $compare = PriceModel::compare($kos->harga_sewa, $predicted);
        }
        $isFavorite = auth()->check()
            ? $kos->favorites()->where('user_id', auth()->id())->exists()
            : false;
        return view('kos.show', compact('kos', 'predicted', 'compare', 'isFavorite'));
    }
}
