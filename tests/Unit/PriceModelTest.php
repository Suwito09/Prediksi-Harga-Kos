<?php

namespace Tests\Unit;

use App\Services\PriceModel;
use PHPUnit\Framework\TestCase;

class PriceModelTest extends TestCase
{
    /** Buat baris sintetis dari rumus yang memakai fitur model (dengan luas). */
    private function syntheticRows(int $n = 60): array
    {
        mt_srand(777);
        $rows = [];
        $areas = \App\Models\Kos::AREAS;
        $tipes = \App\Models\Kos::TIPE_KAMAR;
        $areaBase = [
            'Surabaya Pusat' => 1050000, 'Surabaya Timur' => 900000,
            'Surabaya Barat' => 850000, 'Surabaya Selatan' => 950000,
            'Surabaya Utara' => 800000, 'Sidoarjo' => 650000, 'Gresik' => 600000,
        ];
        $tipeBonus = ['Standar' => 0, 'Deluxe' => 100000, 'Eksklusif' => 200000];
        for ($i = 0; $i < $n; $i++) {
            $data = [
                'area' => $areas[mt_rand(0, count($areas) - 1)],
                'tipe_kamar' => $tipes[mt_rand(0, 2)],
                'luas_m2' => mt_rand(6, 20) + (mt_rand(0, 1) ? 0.5 : 0.0),
                'ac' => (bool) mt_rand(0, 1),
                'kamar_mandi_dalam' => (bool) mt_rand(0, 1),
                'wifi' => (bool) mt_rand(0, 1),
            ];
            // Parkir/dapur/laundry sengaja TIDAK dipakai model (tidak tercantum di data riil).
            $data['harga_sewa'] = $areaBase[$data['area']]
                + $tipeBonus[$data['tipe_kamar']]
                + 25000 * $data['luas_m2']
                + ($data['ac'] ? 150000 : 0)
                + ($data['kamar_mandi_dalam'] ? 120000 : 0)
                + ($data['wifi'] ? 75000 : 0);
            $rows[] = $data;
        }
        return $rows;
    }

    public function test_solve_gauss_elimination(): void
    {
        // 2x + y = 5 ; x + 3y = 10  ->  x=1, y=3
        $x = PriceModel::solve([[2.0, 1.0], [1.0, 3.0]], [5.0, 10.0]);
        $this->assertEqualsWithDelta(1.0, $x[0], 1e-9);
        $this->assertEqualsWithDelta(3.0, $x[1], 1e-9);
    }

    public function test_train_recovers_known_coefficients(): void
    {
        $result = PriceModel::train($this->syntheticRows());
        $c = $result['coefficients'];

        // Rumus sintetis: luas Rp25.000/m², AC Rp150.000, kamar mandi dalam
        // Rp120.000, WiFi Rp75.000, tipe Deluxe +Rp100.000, Eksklusif +Rp200.000.
        $this->assertEqualsWithDelta(25000, $c['luas_m2'], 5000);
        $this->assertEqualsWithDelta(150000, $c['ac'], 15000);
        $this->assertEqualsWithDelta(120000, $c['kamar_mandi_dalam'], 15000);
        $this->assertEqualsWithDelta(75000, $c['wifi'], 15000);
        $this->assertEqualsWithDelta(100000, $c['tipe:Deluxe'], 15000);
        $this->assertEqualsWithDelta(200000, $c['tipe:Eksklusif'], 15000);
        // Parkir/dapur/laundry TIDAK boleh jadi fitur model.
        $this->assertArrayNotHasKey('parkir', $c);
        $this->assertArrayNotHasKey('dapur', $c);
        $this->assertArrayNotHasKey('laundry', $c);
        // Tanpa noise, error latih harus kecil.
        $this->assertLessThan(20000, $result['mae']);
        $this->assertLessThan(30000, $result['rmse']);
        $this->assertSame(60, $result['n']);
        $this->assertCount(13, $c);
    }

    public function test_predict_is_reasonable_and_never_negative(): void
    {
        $result = PriceModel::train($this->syntheticRows());
        $r = PriceModel::predict([
            'area' => 'Surabaya Pusat', 'tipe_kamar' => 'Deluxe',
            'luas_m2' => 12, 'ac' => true, 'wifi' => true,
        ], $result['coefficients']);

        $this->assertGreaterThan(500000, $r['predicted']);
        $this->assertLessThan(3000000, $r['predicted']);
        $this->assertGreaterThan(0, $r['predicted']);
        $this->assertSame((int) round($r['predicted'] * 0.85 / 5000) * 5000, $r['min']);
        $this->assertSame((int) round($r['predicted'] * 1.15 / 5000) * 5000, $r['max']);
        $this->assertLessThan($r['predicted'], $r['min']);
        $this->assertGreaterThan($r['predicted'], $r['max']);
        // Kontribusi terurut menurun.
        $values = array_column($r['contributions'], 'value');
        $sorted = $values;
        rsort($sorted);
        $this->assertSame($sorted, $values);
    }

    public function test_predict_uses_median_fallback_without_luas_m2(): void
    {
        // Tanpa luas, prediksi memakai median per tipe kamar (Standar: 9,0 m²)
        // — hasilnya harus sama dengan input luas 9,0 secara eksplisit.
        $result = PriceModel::train($this->syntheticRows());
        $without = PriceModel::predict([
            'area' => 'Surabaya Timur', 'tipe_kamar' => 'Standar',
        ], $result['coefficients']);
        $with = PriceModel::predict([
            'area' => 'Surabaya Timur', 'tipe_kamar' => 'Standar', 'luas_m2' => 9.0,
        ], $result['coefficients']);
        $this->assertSame($with['predicted'], $without['predicted']);
        $this->assertGreaterThan(500000, $without['predicted']);
        $this->assertLessThan(3000000, $without['predicted']);
    }

    public function test_predict_clamps_to_minimum_price(): void
    {
        // Koefisien ekstrem negatif -> prediksi mentah negatif, hasil tetap >= Rp100.000.
        $coefficients = array_fill_keys(PriceModel::featureNames(), 0.0);
        $coefficients['intercept'] = -5000000;
        $r = PriceModel::predict(['area' => 'Gresik', 'tipe_kamar' => 'Standar'], $coefficients);
        $this->assertSame(PriceModel::MIN_PRICE, $r['predicted']);
        $this->assertGreaterThanOrEqual(PriceModel::MIN_PRICE, $r['min']);
    }

    public function test_compare_classifies_under_and_overpriced(): void
    {
        $this->assertSame('underpriced', PriceModel::compare(800000, 1000000)['status']);
        $this->assertSame('overpriced', PriceModel::compare(1200000, 1000000)['status']);
        $this->assertSame('wajar', PriceModel::compare(1020000, 1000000)['status']);
        $this->assertSame('wajar', PriceModel::compare(980000, 1000000)['status']);
    }

    public function test_split_rows_is_deterministic_and_roughly_80_20(): void
    {
        $rows = $this->syntheticRows(200);
        foreach ($rows as $i => &$row) $row['nama'] = 'Kos Sintetis '.$i;
        unset($row);

        $a = PriceModel::splitRows($rows);
        $b = PriceModel::splitRows($rows);
        // Deterministik: pembagian sama persis bila dipanggil dua kali.
        $this->assertSame(array_column($a['test'], 'nama'), array_column($b['test'], 'nama'));
        $this->assertSame(count($rows), count($a['train']) + count($a['test']));
        // Sekitar 20% masuk data uji (toleransi longgar karena hash).
        $this->assertGreaterThan(20, count($a['test']));
        $this->assertLessThan(60, count($a['test']));
        // Tidak ada baris yang masuk kedua bagian.
        $trainNames = array_column($a['train'], 'nama');
        $testNames = array_column($a['test'], 'nama');
        $this->assertEmpty(array_intersect($trainNames, $testNames));
    }

    public function test_train_with_split_reports_train_and_test_mae(): void
    {
        $rows = $this->syntheticRows(200);
        foreach ($rows as $i => &$row) $row['nama'] = 'Kos Sintetis '.$i;
        unset($row);

        $result = PriceModel::trainWithSplit($rows);
        $this->assertSame(200, $result['n']);
        $this->assertSame($result['n_train'] + $result['n_test'], $result['n']);
        $this->assertGreaterThan(0, $result['test_mae']);
        $this->assertGreaterThan(0, $result['test_rmse']);
        // Data sintetis tanpa noise: MAE uji harus tetap kecil.
        $this->assertLessThan(20000, $result['mae']);
        $this->assertLessThan(20000, $result['test_mae']);
    }
}
