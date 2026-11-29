<?php

namespace Tests\Feature;

use App\Models\Kos;
use App\Models\Prediction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PredictionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_authenticated_user_can_predict_and_it_is_saved_to_history(): void
    {
        $user = User::where('email', 'pencari@demo.local')->firstOrFail();
        $before = Prediction::where('user_id', $user->id)->count();

        $response = $this->actingAs($user)->post('/prediksi', [
            'area' => 'Surabaya Timur',
            'tipe_kamar' => 'Standar',
            'luas_m2' => 9,
            'ac' => '1',
            'wifi' => '1',
        ]);

        $response->assertOk();
        $response->assertSee('Hasil Prediksi');
        $this->assertSame($before + 1, Prediction::where('user_id', $user->id)->count());

        $saved = Prediction::where('user_id', $user->id)->latest('id')->first();
        $this->assertGreaterThan(0, $saved->predicted_price);
        $this->assertLessThan($saved->predicted_price, $saved->min_price);
        $this->assertGreaterThan($saved->predicted_price, $saved->max_price);
        $this->assertEqualsWithDelta($saved->predicted_price * 0.85, $saved->min_price, 5000);
        $this->assertEqualsWithDelta($saved->predicted_price * 1.15, $saved->max_price, 5000);
        $this->assertNotEmpty($saved->top_factors);
    }

    public function test_guest_can_predict_but_it_is_not_saved(): void
    {
        $before = Prediction::count();
        $response = $this->post('/prediksi', [
            'area' => 'Sidoarjo', 'tipe_kamar' => 'Deluxe', 'luas_m2' => 12,
        ]);
        $response->assertOk();
        $response->assertSee('Hasil Prediksi');
        $this->assertSame($before, Prediction::count());
    }

    public function test_prediction_validation_rejects_bad_input(): void
    {
        $user = User::where('email', 'pencari@demo.local')->firstOrFail();
        $this->actingAs($user)->post('/prediksi', ['area' => 'Jakarta', 'tipe_kamar' => 'Standar'])
            ->assertSessionHasErrors('area');
        $this->actingAs($user)->post('/prediksi', ['area' => 'Gresik', 'tipe_kamar' => 'Sultan'])
            ->assertSessionHasErrors('tipe_kamar');
    }

    public function test_prediction_requires_luas_m2(): void
    {
        // Luas kamar wajib diisi di form prediksi (model memakainya).
        $user = User::where('email', 'pencari@demo.local')->firstOrFail();
        $this->actingAs($user)->post('/prediksi', [
            'area' => 'Surabaya Barat', 'tipe_kamar' => 'Eksklusif', 'ac' => '1',
        ])->assertSessionHasErrors('luas_m2');
        $this->actingAs($user)->post('/prediksi', [
            'area' => 'Surabaya Barat', 'tipe_kamar' => 'Eksklusif', 'luas_m2' => 1,
        ])->assertSessionHasErrors('luas_m2');
    }

    public function test_prediction_history_only_shows_own_predictions(): void
    {
        $pencari = User::where('email', 'pencari@demo.local')->firstOrFail();
        $pemilik = User::where('email', 'pemilik@demo.local')->firstOrFail();

        $this->actingAs($pencari)->get('/riwayat-prediksi')->assertOk()
            ->assertSee('Riwayat Prediksi Saya');
        $this->assertTrue($pencari->predictions()->exists());

        // Pemilik tidak punya riwayat prediksi -> halaman kosong, bukan data pencari.
        $response = $this->actingAs($pemilik)->get('/riwayat-prediksi')->assertOk();
        $response->assertSee('Belum ada riwayat prediksi');
    }
}
