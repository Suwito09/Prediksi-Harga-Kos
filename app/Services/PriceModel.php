<?php

namespace App\Services;

use App\Models\Kos;
use App\Models\ModelCoefficient;
use App\Models\ModelMetric;
use Illuminate\Support\Facades\DB;

/**
 * Regresi linear sederhana, murni PHP (tanpa library ML eksternal).
 *
 * Fitur (13):
 *   intercept, luas kamar (m²), dummy area (6 — baseline: Surabaya Pusat),
 *   dummy tipe kamar (2 — baseline: Standar),
 *   ac, kamar_mandi_dalam, wifi (0/1).
 *
 * Diselesaikan dengan persamaan normal + ridge sangat kecil
 * (lambda = 1e-6, tidak diterapkan pada intercept) via eliminasi
 * Gauss dengan partial pivoting. Ridge harus sangat kecil karena
 * fitur tidak distandardisasi: lambda besar (mis. 1.0) menyusutkan
 * koefisien dummy area/fasilitas secara berlebihan.
 *
 * ASAL UKURAN — baca dengan hati-hati:
 * - 40 dari 418 listing punya ukuran ASLI dari halaman detail Mamikos
 *   (29 Nov 2026). 378 sisanya diisi MEDIAN ukuran per tipe kamar yang
 *   dihitung dari 40 data detail itu (Standar 9,0 / Deluxe 10,56 /
 *   Eksklusif 14,3 m²) dan ditandai size_source=estimated_median di CSV.
 *   Karena 378 ukuran adalah estimasi dengan hanya 3 nilai berbeda,
 *   sinyal luas di model ini LEMAH: luas hampir kolinear dengan tipe
 *   kamar, dan koefisiennya kecil. MAE nyaris tidak berubah dibanding
 *   model tanpa luas — itu hasil yang jujur, bukan bug.
 * - Bila input prediksi tidak menyertakan luas (mis. kos buatan user
 *   tanpa luas), dipakai median per tipe kamar (MEDIAN_SIZE) sebagai
 *   fallback, bukan 0.
 *
 * EVALUASI LATIH/UJI (train/test split 80/20):
 * - Dataset dibagi secara DETERMINISTIK berdasarkan hash nama kos
 *   (crc32 dari nama yang dinormalisasi, 20% terkecil jadi data uji),
 *   sehingga pembagiannya stabil antar retrain dan tidak tergantung
 *   urutan baris. Model hanya dilatih dari 80% data latih; MAE/RMSE
 *   dilaporkan terpisah untuk data latih dan data uji. MAE data uji
 *   adalah ukuran akurasi yang jujur — MAE data latih selalu lebih
 *   optimistis karena model sudah "melihat" data itu saat melatih.
 *
 * YANG SENGAJA TIDAK DIPAKAI:
 * - Parkir/dapur: di 40 sampel detail, parkir dan dapur = 1 untuk
 *   SEMUA listing (konstan) — tidak ada informasi untuk dipelajari.
 * - Laundry: DIUJI dan DITOLAK. Menambahkannya menurunkan MAE latih
 *   dari Rp306.895 ke Rp290.007, tapi koefisien luas membalik jadi
 *   NEGATIF (−Rp3.672/m² — kamar lebih besar jadi lebih murah, jelas
 *   salah) dan koefisien laundry membengkak (+Rp351.370). Penyebabnya:
 *   laundry hanya diketahui untuk 40 baris detail (17 ya / 23 "tidak
 *   tercantum"), sementara 378 baris sisanya dipaksa 0 padahal tidak
 *   diketahui — jadi laundry hanya menandai "salah satu dari 17 kos
 *   detail yang kebetulan mahal". Sinyal palsu; tidak dipakai.
 *
 * Model ini dilatih dari 418 LISTING ASLI Mamikos Surabaya dan sekitarnya
 * (scraping 29 Nov 2026, 40 di antaranya dilengkapi data halaman detail;
 * 240 listing tambahan dari batch harga termahal dan termurah, setelah
 * dedup nama). Rentang harga Rp125.000–Rp3.500.000/bulan. Cakupan area
 * kini lengkap untuk Surabaya (Timur/Barat/Pusat/Selatan), tapi Surabaya
 * Utara, Sidoarjo, dan Gresik masing-masing hanya 0–1 sampel — prediksi
 * untuk area itu tidak berdasar data (koefisien dummy-nya ~0).
 */
class PriceModel
{
    public const AREAS = Kos::AREAS;
    /** Fasilitas yang dipakai sebagai fitur model (terverifikasi di semua listing). */
    public const MODEL_FACILITIES = ['ac', 'kamar_mandi_dalam', 'wifi'];
    /** Tipe kamar sebagai dummy (baseline: Standar). */
    public const TIPE_DUMMIES = ['Deluxe', 'Eksklusif'];
    public const BASELINE_AREA = 'Surabaya Pusat';
    public const RIDGE_LAMBDA = 1e-6;
    public const MIN_PRICE = 100000;
    /** Fraksi dataset yang disisihkan sebagai data uji (deterministik). */
    public const TEST_FRACTION = 0.2;
    /**
     * Median ukuran kamar (m²) per tipe, dihitung dari 40 listing yang
     * ukuran aslinya tercantum di halaman detail Mamikos (29 Nov 2026).
     * Dipakai sebagai fallback bila input tidak menyertakan luas.
     * Perhatian: Eksklusif hanya dari 2 sampel — mediannya paling rapuh.
     */
    public const MEDIAN_SIZE = ['Standar' => 9.0, 'Deluxe' => 10.56, 'Eksklusif' => 14.3];

    /** Nama fitur, urut sesuai vektor. */
    public static function featureNames(): array
    {
        $names = ['intercept', 'luas_m2'];
        foreach (self::AREAS as $area) {
            if ($area !== self::BASELINE_AREA) $names[] = 'area:'.$area;
        }
        foreach (self::TIPE_DUMMIES as $t) $names[] = 'tipe:'.$t;
        foreach (self::MODEL_FACILITIES as $f) $names[] = $f;
        return $names;
    }

    /** Label ramah untuk sebuah fitur (untuk penjelasan kontribusi). */
    public static function featureLabel(string $feature): string
    {
        if ($feature === 'intercept') return 'Harga dasar';
        if ($feature === 'luas_m2') return 'Luas kamar (per m²)';
        if (str_starts_with($feature, 'area:')) return 'Area '.substr($feature, 5);
        if (str_starts_with($feature, 'tipe:')) return 'Tipe '.substr($feature, 5);
        return Kos::FACILITY_LABELS[$feature] ?? $feature;
    }

    /** Ubah input mentah menjadi vektor fitur numerik. */
    public static function vector(array $input): array
    {
        $v = [1.0];
        // Luas: bila tidak disertakan, pakai median per tipe kamar.
        $luas = $input['luas_m2'] ?? null;
        $v[] = ($luas === null || $luas === '')
            ? (float) (self::MEDIAN_SIZE[$input['tipe_kamar'] ?? 'Standar'] ?? 9.0)
            : (float) $luas;
        foreach (self::AREAS as $area) {
            if ($area !== self::BASELINE_AREA) $v[] = (($input['area'] ?? '') === $area) ? 1.0 : 0.0;
        }
        foreach (self::TIPE_DUMMIES as $t) $v[] = (($input['tipe_kamar'] ?? 'Standar') === $t) ? 1.0 : 0.0;
        foreach (self::MODEL_FACILITIES as $f) $v[] = ! empty($input[$f]) ? 1.0 : 0.0;
        return $v;
    }

    /**
     * Latih dari baris [features..., harga]. Mengembalikan
     * ['coefficients' => [feature => nilai], 'mae' => float, 'rmse' => float, 'n' => int].
     */
    public static function train(array $rows): array
    {
        $n = count($rows);
        if ($n < 20) {
            throw new \InvalidArgumentException('Butuh minimal 20 data untuk melatih model.');
        }
        $p = count(self::featureNames());
        $x = [];
        $y = [];
        foreach ($rows as $row) {
            $x[] = self::vector($row);
            $y[] = (float) $row['harga_sewa'];
        }

        // X^T X dan X^T y
        $xtx = array_fill(0, $p, array_fill(0, $p, 0.0));
        $xty = array_fill(0, $p, 0.0);
        for ($i = 0; $i < $n; $i++) {
            for ($a = 0; $a < $p; $a++) {
                $xty[$a] += $x[$i][$a] * $y[$i];
                for ($b = 0; $b < $p; $b++) {
                    $xtx[$a][$b] += $x[$i][$a] * $x[$i][$b];
                }
            }
        }
        // Ridge sangat kecil (bukan pada intercept), hanya sebagai
        // pengaman numerik bila matriks nyaris singular.
        for ($a = 1; $a < $p; $a++) $xtx[$a][$a] += self::RIDGE_LAMBDA;

        $beta = self::solve($xtx, $xty);
        $names = self::featureNames();
        $coefficients = [];
        foreach ($names as $i => $name) $coefficients[$name] = $beta[$i];

        // Metrik pada data latih.
        $abs = 0.0;
        $sq = 0.0;
        foreach ($rows as $row) {
            $pred = self::predictRaw($row, $coefficients);
            $err = $pred - (float) $row['harga_sewa'];
            $abs += abs($err);
            $sq += $err * $err;
        }

        return [
            'coefficients' => $coefficients,
            'mae' => $abs / $n,
            'rmse' => sqrt($sq / $n),
            'n' => $n,
        ];
    }

    /** Eliminasi Gauss dengan partial pivoting untuk A·x = b. */
    public static function solve(array $a, array $b): array
    {
        $n = count($b);
        // Matriks augmented.
        for ($i = 0; $i < $n; $i++) $a[$i][] = $b[$i];

        for ($col = 0; $col < $n; $col++) {
            // Pivot: baris dengan |nilai| terbesar di kolom ini.
            $pivot = $col;
            for ($r = $col + 1; $r < $n; $r++) {
                if (abs($a[$r][$col]) > abs($a[$pivot][$col])) $pivot = $r;
            }
            if (abs($a[$pivot][$col]) < 1e-12) {
                throw new \RuntimeException('Matriks singular — tidak bisa melatih model.');
            }
            if ($pivot !== $col) {
                $tmp = $a[$col]; $a[$col] = $a[$pivot]; $a[$pivot] = $tmp;
            }
            for ($r = $col + 1; $r < $n; $r++) {
                $factor = $a[$r][$col] / $a[$col][$col];
                for ($c = $col; $c <= $n; $c++) $a[$r][$c] -= $factor * $a[$col][$c];
            }
        }

        $x = array_fill(0, $n, 0.0);
        for ($i = $n - 1; $i >= 0; $i--) {
            $sum = $a[$i][$n];
            for ($j = $i + 1; $j < $n; $j++) $sum -= $a[$i][$j] * $x[$j];
            $x[$i] = $sum / $a[$i][$i];
        }
        return $x;
    }

    /** Prediksi mentah (float, bisa negatif — diklem di predict()). */
    public static function predictRaw(array $input, ?array $coefficients = null): float
    {
        $coefficients ??= self::loadCoefficients();
        $v = self::vector($input);
        $names = self::featureNames();
        $sum = 0.0;
        foreach ($names as $i => $name) $sum += ($coefficients[$name] ?? 0.0) * $v[$i];
        return $sum;
    }

    /**
     * Prediksi lengkap: harga (dibulatkan ke Rp5.000, min Rp100.000),
     * rentang wajar ±15%, dan kontribusi fitur terbesar.
     */
    public static function predict(array $input, ?array $coefficients = null): array
    {
        $coefficients ??= self::loadCoefficients();
        $raw = self::predictRaw($input, $coefficients);
        $price = max(self::MIN_PRICE, (int) round($raw / 5000) * 5000);
        $min = max(self::MIN_PRICE, (int) round($price * 0.85 / 5000) * 5000);
        $max = (int) round($price * 1.15 / 5000) * 5000;

        // Kontribusi tiap fitur (koefisien × nilai), urut terbesar.
        $v = self::vector($input);
        $names = self::featureNames();
        $contrib = [];
        foreach ($names as $i => $name) {
            if ($v[$i] == 0.0) continue;
            $contrib[] = [
                'feature' => $name,
                'label' => self::featureLabel($name),
                'value' => ($coefficients[$name] ?? 0.0) * $v[$i],
            ];
        }
        usort($contrib, fn ($a, $b) => $b['value'] <=> $a['value']);

        return [
            'predicted' => $price,
            'min' => $min,
            'max' => $max,
            'contributions' => $contrib,
        ];
    }

    /** Bandingkan harga aktual dengan prediksi: underpriced / wajar / overpriced. */
    public static function compare(int $actual, int $predicted): array
    {
        if ($predicted <= 0) return ['status' => 'wajar', 'label' => 'Wajar', 'diff_pct' => 0.0];
        $diffPct = ($actual - $predicted) / $predicted * 100;
        if ($diffPct < -5) return ['status' => 'underpriced', 'label' => 'Underpriced — di bawah prediksi', 'diff_pct' => round($diffPct, 1)];
        if ($diffPct > 5) return ['status' => 'overpriced', 'label' => 'Overpriced — di atas prediksi', 'diff_pct' => round($diffPct, 1)];
        return ['status' => 'wajar', 'label' => 'Wajar', 'diff_pct' => round($diffPct, 1)];
    }

    /**
     * Bagi baris menjadi data latih / data uji secara DETERMINISTIK
     * berdasarkan hash nama kos (crc32 dari nama yang dinormalisasi).
     * Baris dengan bucket < 20% menjadi data uji. Pembagian stabil
     * antar retrain dan tidak tergantung urutan baris di database.
     * Setiap baris harus membawa kunci 'nama' (atau 'name').
     */
    public static function splitRows(array $rows, float $testFraction = self::TEST_FRACTION): array
    {
        $train = [];
        $test = [];
        $threshold = (int) round($testFraction * 100);
        foreach ($rows as $row) {
            $key = strtolower(preg_replace('/\s+/', ' ', trim($row['nama'] ?? $row['name'] ?? '')));
            $bucket = abs(crc32($key)) % 100;
            if ($bucket < $threshold) {
                $test[] = $row;
            } else {
                $train[] = $row;
            }
        }
        return ['train' => $train, 'test' => $test];
    }

    /** Hitung MAE/RMSE sekumpulan baris dengan koefisien tertentu. */
    public static function evaluate(array $rows, array $coefficients): array
    {
        $n = count($rows);
        if ($n === 0) return ['mae' => 0.0, 'rmse' => 0.0, 'n' => 0];
        $abs = 0.0;
        $sq = 0.0;
        foreach ($rows as $row) {
            $err = self::predictRaw($row, $coefficients) - (float) $row['harga_sewa'];
            $abs += abs($err);
            $sq += $err * $err;
        }
        return ['mae' => $abs / $n, 'rmse' => sqrt($sq / $n), 'n' => $n];
    }

    /**
     * Latih dengan pembagian latih/uji 80/20 yang deterministik.
     * Model HANYA dilatih dari 80% data latih; metrik dilaporkan
     * terpisah untuk data latih ('mae'/'rmse') dan data uji
     * ('test_mae'/'test_rmse'). 'n' = total, 'n_train'/'n_test' = jumlah
     * masing-masing bagian.
     */
    public static function trainWithSplit(array $rows, float $testFraction = self::TEST_FRACTION): array
    {
        $split = self::splitRows($rows, $testFraction);
        $result = self::train($split['train']);
        $testEval = self::evaluate($split['test'], $result['coefficients']);
        $result['test_mae'] = $testEval['mae'];
        $result['test_rmse'] = $testEval['rmse'];
        $result['n'] = count($rows);
        $result['n_train'] = count($split['train']);
        $result['n_test'] = count($split['test']);
        return $result;
    }

    /** Latih dari semua kos di DB, simpan koefisien + metrik (transaksional). */
    public static function trainFromDatabase(): array
    {
        $rows = Kos::all()->map(fn (Kos $k) => array_merge(
            ['nama' => $k->nama],
            $k->toFeatures(),
            ['harga_sewa' => $k->harga_sewa]
        ))->all();
        $result = self::trainWithSplit($rows);
        DB::transaction(function () use ($result) {
            ModelCoefficient::query()->delete();
            foreach ($result['coefficients'] as $feature => $value) {
                ModelCoefficient::create(['feature' => $feature, 'coefficient' => $value]);
            }
            ModelMetric::query()->delete();
            ModelMetric::create([
                'mae' => $result['mae'],
                'rmse' => $result['rmse'],
                'test_mae' => $result['test_mae'],
                'test_rmse' => $result['test_rmse'],
                'n_samples' => $result['n'],
                'n_train' => $result['n_train'],
                'n_test' => $result['n_test'],
                'trained_at' => now(),
            ]);
        });
        return $result;
    }

    public static function loadCoefficients(): array
    {
        $rows = ModelCoefficient::pluck('coefficient', 'feature')->all();
        if (empty($rows)) {
            throw new \RuntimeException('Model belum dilatih. Jalankan seeder atau retrain dari admin.');
        }
        return $rows;
    }

    public static function isTrained(): bool
    {
        return ModelCoefficient::exists();
    }

    public static function latestMetric(): ?ModelMetric
    {
        return ModelMetric::latest('id')->first();
    }
}
