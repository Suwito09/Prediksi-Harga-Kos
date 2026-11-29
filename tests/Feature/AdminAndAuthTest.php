<?php

namespace Tests\Feature;

use App\Models\Favorite;
use App\Models\Kos;
use App\Models\ModelMetric;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAndAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_register_creates_pencari_and_redirects_to_verification(): void
    {
        $response = $this->post('/register', [
            'name' => 'User Baru',
            'email' => 'baru@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'pencari',
        ]);
        $response->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'baru@example.com')->firstOrFail();
        $this->assertSame('pencari', $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_register_cannot_create_admin(): void
    {
        $this->post('/register', [
            'name' => 'Nakal', 'email' => 'nakal@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'nakal@example.com']);
    }

    public function test_demo_accounts_can_login(): void
    {
        foreach (['admin@demo.local', 'pemilik@demo.local', 'pencari@demo.local'] as $email) {
            $this->post('/login', ['email' => $email, 'password' => 'demo1234'])
                ->assertRedirect('/');
            $this->assertAuthenticated();
            $this->post('/logout');
        }
    }

    public function test_admin_dashboard_shows_model_accuracy_and_retrain_works(): void
    {
        $admin = User::where('email', 'admin@demo.local')->firstOrFail();
        $response = $this->actingAs($admin)->get('/admin');
        $response->assertOk();
        $response->assertSee('Akurasi Model');
        $response->assertSee('MAE');

        $old = ModelMetric::latest('id')->first();
        $this->actingAs($admin)->post('/admin/retrain')->assertRedirect('/admin');
        $new = ModelMetric::latest('id')->first();
        $this->assertNotSame($old->id, $new->id);
        $this->assertGreaterThan(0, $new->mae);
        $this->assertGreaterThan(0, $new->rmse);
        $this->assertSame(418, $new->n_samples);
        // Evaluasi latih/uji yang jujur: model dilatih dari 80%, diuji di 20%.
        $this->assertGreaterThan(0, $new->test_mae);
        $this->assertGreaterThan(0, $new->test_rmse);
        $this->assertSame($new->n_train + $new->n_test, $new->n_samples);
        $this->assertGreaterThan(0, $new->n_test);
    }

    public function test_non_admin_cannot_access_admin_or_retrain(): void
    {
        $pencari = User::where('email', 'pencari@demo.local')->firstOrFail();
        $this->actingAs($pencari)->get('/admin')->assertForbidden();
        $this->actingAs($pencari)->post('/admin/retrain')->assertForbidden();
    }

    public function test_pencari_can_toggle_favorite(): void
    {
        $pencari = User::where('email', 'pencari@demo.local')->firstOrFail();
        $kos = Kos::firstOrFail();
        Favorite::where('user_id', $pencari->id)->where('kos_id', $kos->id)->delete();

        $this->actingAs($pencari)->post("/favorit/{$kos->id}")->assertRedirect();
        $this->assertDatabaseHas('favorites', ['user_id' => $pencari->id, 'kos_id' => $kos->id]);

        $this->actingAs($pencari)->post("/favorit/{$kos->id}")->assertRedirect();
        $this->assertDatabaseMissing('favorites', ['user_id' => $pencari->id, 'kos_id' => $kos->id]);
    }

    public function test_audit_log_records_kos_creation(): void
    {
        $pemilik = User::where('email', 'pemilik@demo.local')->firstOrFail();
        $this->actingAs($pemilik)->post('/kelola-kos', [
            'nama' => 'Kos Audit Test', 'area' => 'Gresik', 'tipe_kamar' => 'Standar',
            'luas_m2' => 12, 'harga_sewa' => 700000,
        ])->assertRedirect(route('kos.manage'));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $pemilik->id, 'action' => 'kos.create', 'object_type' => 'Kos',
        ]);
    }
}
