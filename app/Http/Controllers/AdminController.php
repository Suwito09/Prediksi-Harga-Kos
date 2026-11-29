<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Kos;
use App\Models\ModelCoefficient;
use App\Models\Prediction;
use App\Models\User;
use App\Services\PriceModel;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'counts' => [
                'kos' => Kos::count(),
                'users' => User::count(),
                'predictions' => Prediction::count(),
            ],
            'metric' => PriceModel::latestMetric(),
            'coefficients' => ModelCoefficient::orderBy('id')->get(),
            'logs' => AuditLog::with('user')->orderByDesc('created_at')->take(20)->get(),
        ]);
    }

    /** Latih ulang model dari data kos yang ada di database (data seed). */
    public function retrain()
    {
        $result = DB::transaction(function () {
            return PriceModel::trainFromDatabase();
        });
        AuditLog::record(auth()->user(), 'model.retrain', null, null, [
            'mae' => round($result['mae']), 'rmse' => round($result['rmse']),
            'test_mae' => round($result['test_mae']), 'test_rmse' => round($result['test_rmse']),
            'n' => $result['n'], 'n_train' => $result['n_train'], 'n_test' => $result['n_test'],
        ]);
        return back()->with('status', sprintf(
            'Model dilatih ulang dari %d kos (%d latih, %d uji). MAE latih Rp%s, MAE uji Rp%s.',
            $result['n'], $result['n_train'], $result['n_test'],
            number_format($result['mae'], 0, ',', '.'),
            number_format($result['test_mae'], 0, ',', '.')
        ));
    }

    public function kos()
    {
        $kosList = Kos::with('owner')->orderByDesc('created_at')->paginate(20);
        return view('admin.kos', compact('kosList'));
    }

    public function auditLogs()
    {
        $logs = AuditLog::with('user')->orderByDesc('created_at')->paginate(30);
        return view('admin.audit', compact('logs'));
    }
}
