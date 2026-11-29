<?php

namespace Database\Seeders;

use App\Models\Kos;
use App\Models\User;
use App\Services\PriceModel;
use Illuminate\Database\Seeder;

/**
 * Dataset contoh ~60 kos Surabaya & sekitarnya.
 *
 * PENTING: harga dibuat dari RUMUS (bukan data pasar riil):
 *   harga = base area + luas × Rp32.000 + bonus tipe kamar
 *         + bonus tiap fasilitas + noise kecil (±Rp40.000),
 *   dibulatkan ke kelipatan Rp5.000.
 * Deterministik: mt_srand() tetap, jadi setiap seed menghasilkan
 * dataset yang sama dan model yang sama.
 */
class KosSeeder extends Seeder
{
    public const AREA_BASE = [
        'Surabaya Pusat' => 1050000,
        'Surabaya Timur' => 900000,
        'Surabaya Barat' => 850000,
        'Surabaya Selatan' => 950000,
        'Surabaya Utara' => 800000,
        'Sidoarjo' => 650000,
        'Gresik' => 600000,
    ];

    public const TIPE_BONUS = ['Standar' => 0, 'Deluxe' => 100000, 'Eksklusif' => 200000];

    public const FACILITY_BONUS = [
        'ac' => 150000,
        'kamar_mandi_dalam' => 120000,
        'wifi' => 75000,
        'parkir' => 50000,
        'dapur' => 65000,
        'laundry' => 55000,
    ];

    public static function priceFor(array $data): int
    {
        $price = self::AREA_BASE[$data['area']]
            + (float) $data['luas_m2'] * 32000
            + self::TIPE_BONUS[$data['tipe_kamar']];
        foreach (self::FACILITY_BONUS as $f => $bonus) {
            if (! empty($data[$f])) $price += $bonus;
        }
        return (int) round($price / 5000) * 5000;
    }

    public function run(): void
    {
        $pemilik = User::where('email', 'pemilik@demo.local')->firstOrFail();
        $admin = User::where('email', 'admin@demo.local')->firstOrFail();

        mt_srand(20261129);

        $streets = [
            'Surabaya Pusat' => ['Jl. Tunjungan', 'Jl. Embong Malang', 'Jl. Blauran', 'Jl. Kedungdoro'],
            'Surabaya Timur' => ['Jl. Raya Nginden', 'Jl. Manyar Kertoarjo', 'Jl. Dharmahusada', 'Jl. Sutorejo'],
            'Surabaya Barat' => ['Jl. Raya Menganti', 'Jl. Lontar', 'Jl. Babatan', 'Jl. Lidah Wetan'],
            'Surabaya Selatan' => ['Jl. Raya Wonocolo', 'Jl. Jemursari', 'Jl. Gayungsari', 'Jl. Siwalankerto'],
            'Surabaya Utara' => ['Jl. Perak Barat', 'Jl. Kalimas', 'Jl. Dupak', 'Jl. Gresik'],
            'Sidoarjo' => ['Jl. Raya Sidoarjo', 'Jl. Pahlawan', 'Jl. Candi', 'Jl. Waru'],
            'Gresik' => ['Jl. Raya Gresik', 'Jl. Pahlawan Gresik', 'Jl. Veteran', 'Jl. Manyar'],
        ];
        $names = ['Asri', 'Sejahtera', 'Mawar', 'Melati', 'Barokah', 'Damai', 'Ceria', 'Harmoni', 'Sakinah', 'Pelangi'];

        $areas = Kos::AREAS;
        $i = 0;
        foreach ($areas as $areaIdx => $area) {
            // 8-9 kos per area = 60 total (Pusat, Timur, Selatan, Utara dapat 9).
            $count = in_array($area, ['Surabaya Pusat', 'Surabaya Timur', 'Surabaya Selatan', 'Surabaya Utara'], true) ? 9 : 8;
            for ($j = 0; $j < $count; $j++) {
                $i++;
                $tipe = Kos::TIPE_KAMAR[mt_rand(0, 2)];
                $luas = mt_rand(9, 36) + (mt_rand(0, 1) ? 0.5 : 0);
                $data = [
                    'area' => $area,
                    'tipe_kamar' => $tipe,
                    'luas_m2' => $luas,
                    // Fasilitas diundi independen dari tipe kamar, supaya
                    // koefisien model merefleksikan efek tiap fasilitas
                    // (bukan terserap efek tipe kamar yang tak dimodelkan).
                    'ac' => (bool) mt_rand(0, 1),
                    'kamar_mandi_dalam' => (bool) mt_rand(0, 1),
                    'wifi' => (bool) mt_rand(0, 1),
                    'parkir' => (bool) mt_rand(0, 1),
                    'dapur' => (bool) mt_rand(0, 1),
                    'laundry' => (bool) mt_rand(0, 1),
                ];
                $harga = self::priceFor($data) + mt_rand(-2, 2) * 20000;
                $harga = max(300000, (int) round($harga / 5000) * 5000);

                Kos::create(array_merge($data, [
                    'user_id' => ($i % 3 === 0) ? $admin->id : $pemilik->id,
                    'nama' => 'Kos '.$names[($i - 1) % count($names)].' '.($areaIdx + 1).'-'.($j + 1),
                    'harga_sewa' => $harga,
                    'alamat' => $streets[$area][mt_rand(0, 3)].' No. '.mt_rand(1, 120).', '.$area,
                    'deskripsi' => 'Kamar tipe '.$tipe.', luas '.$luas.' m², di '.$area.'. Dekat kampus dan akses transportasi umum.',
                ]));
            }
        }

        // Latih model dari data seed, simpan koefisien + metrik.
        $result = PriceModel::trainFromDatabase();
        $this->command->info(sprintf(
            'Model dilatih dari %d kos: MAE Rp%s, RMSE Rp%s.',
            $result['n'], number_format($result['mae'], 0, ',', '.'), number_format($result['rmse'], 0, ',', '.')
        ));
    }
}
