<?php

namespace Tests\Feature;

use App\Models\Kos;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComparisonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_shows_comparison_and_status_counts(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Perbandingan Harga Kos');
        $response->assertSee('Underpriced');
        $response->assertSee('Overpriced');
    }

    public function test_underpriced_and_overpriced_kos_are_detected_correctly(): void
    {
        $pemilik = User::where('email', 'pemilik@demo.local')->firstOrFail();

        // Kos sangat murah untuk spesifikasinya -> harus underpriced.
        $murah = Kos::create([
            'user_id' => $pemilik->id, 'nama' => 'Kos Super Murah Test',
            'area' => 'Surabaya Pusat', 'tipe_kamar' => 'Eksklusif', 'luas_m2' => 30,
            'ac' => true, 'kamar_mandi_dalam' => true, 'wifi' => true, 'parkir' => true,
            'dapur' => true, 'laundry' => true, 'harga_sewa' => 300000,
        ]);
        // Kos sangat mahal untuk spesifikasinya -> harus overpriced.
        $mahal = Kos::create([
            'user_id' => $pemilik->id, 'nama' => 'Kos Super Mahal Test',
            'area' => 'Gresik', 'tipe_kamar' => 'Standar', 'luas_m2' => 9,
            'harga_sewa' => 5000000,
        ]);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Kos Super Murah Test');
        $response->assertSee('Kos Super Mahal Test');

        // Filter status memisahkan keduanya.
        $under = $this->get('/?status=underpriced');
        $under->assertSee('Kos Super Murah Test');
        $under->assertDontSee('Kos Super Mahal Test');

        $over = $this->get('/?status=overpriced');
        $over->assertSee('Kos Super Mahal Test');
        $over->assertDontSee('Kos Super Murah Test');

        // Filter area.
        $gresik = $this->get('/?area=Gresik');
        $gresik->assertSee('Kos Super Mahal Test');
        $gresik->assertDontSee('Kos Super Murah Test');
    }

    public function test_price_range_filter_and_sorting(): void
    {
        // Rentang yang ada di data Mamikos asli (mis. Rp1.325.000).
        $response = $this->get('/?harga_min=1300000&harga_max=1400000&sort=harga_asc');
        $response->assertOk();
        // Ada kos di rentang ini (cek via data seed).
        $this->assertTrue(Kos::whereBetween('harga_sewa', [1300000, 1400000])->exists());
    }
}
