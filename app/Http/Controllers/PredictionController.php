<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Kos;
use App\Models\Prediction;
use App\Services\PriceModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PredictionController extends Controller
{
    public function form()
    {
        return view('prediksi.form', ['areas' => Kos::AREAS, 'result' => null, 'input' => null]);
    }

    public function predict(Request $request)
    {
        $data = $request->validate([
            'area' => ['required', 'in:'.implode(',', Kos::AREAS)],
            'tipe_kamar' => ['required', 'in:'.implode(',', Kos::TIPE_KAMAR)],
            'luas_m2' => ['required', 'numeric', 'min:3', 'max:200'],
        ]);
        $input = $data;
        // Hanya fasilitas yang dipakai model (AC, kamar mandi dalam, WiFi).
        // Luas kamar wajib diisi (model memakainya); parkir/dapur/laundry
        // tidak ditanyakan karena tidak dipakai model (lihat PriceModel).
        foreach (PriceModel::MODEL_FACILITIES as $f) $input[$f] = $request->boolean($f);

        $result = PriceModel::predict($input);

        if (auth()->check()) {
            DB::transaction(function () use ($request, $input, $result) {
                $prediction = Prediction::create(array_merge($input, [
                    'user_id' => auth()->id(),
                    'predicted_price' => $result['predicted'],
                    'min_price' => $result['min'],
                    'max_price' => $result['max'],
                    'top_factors' => array_slice($result['contributions'], 0, 3),
                ]));
                AuditLog::record(auth()->user(), 'prediction.create', $prediction, null, [
                    'area' => $input['area'], 'predicted' => $result['predicted'],
                ]);
            });
        }

        return view('prediksi.form', [
            'areas' => Kos::AREAS,
            'result' => $result,
            'input' => $input,
        ]);
    }

    /** Riwayat prediksi milik user yang login. */
    public function history()
    {
        $predictions = auth()->user()->predictions()->orderByDesc('created_at')->paginate(15);
        return view('prediksi.history', compact('predictions'));
    }
}
