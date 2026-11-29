<?php

namespace Tests\Feature;

use App\Models\Kos;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KosCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function kosData(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Kos Test Baru',
            'area' => 'Surabaya Timur',
            'tipe_kamar' => 'Standar',
            'luas_m2' => 15,
            'harga_sewa' => 900000,
            'ac' => '1',
            'wifi' => '1',
        ], $overrides);
    }

    public function test_pemilik_can_create_and_edit_own_kos(): void
    {
        $pemilik = User::where('email', 'pemilik@demo.local')->firstOrFail();

        $this->actingAs($pemilik)->post('/kelola-kos', $this->kosData())
            ->assertRedirect(route('kos.manage'));
        $kos = Kos::where('nama', 'Kos Test Baru')->firstOrFail();
        $this->assertSame($pemilik->id, $kos->user_id);
        $this->assertTrue($kos->ac);

        $this->actingAs($pemilik)->put("/kelola-kos/{$kos->id}", $this->kosData([
            'nama' => 'Kos Test Diubah', 'harga_sewa' => 950000,
        ]))->assertRedirect(route('kos.manage'));
        $this->assertSame(950000, $kos->fresh()->harga_sewa);
    }

    public function test_pemilik_cannot_edit_or_delete_other_owners_kos(): void
    {
        $pemilik = User::where('email', 'pemilik@demo.local')->firstOrFail();
        $admin = User::where('email', 'admin@demo.local')->firstOrFail();
        // Semua kos seed milik pemilik demo, jadi buat satu kos milik admin.
        $adminKos = Kos::create([
            'user_id' => $admin->id, 'nama' => 'Kos Milik Admin',
            'area' => 'Surabaya Pusat', 'tipe_kamar' => 'Standar',
            'luas_m2' => null, 'harga_sewa' => 1200000,
        ]);

        $this->actingAs($pemilik)->get("/kelola-kos/{$adminKos->id}/edit")->assertForbidden();
        $this->actingAs($pemilik)->put("/kelola-kos/{$adminKos->id}", $this->kosData(['nama' => 'Dicuri']))
            ->assertForbidden();
        $this->actingAs($pemilik)->delete("/kelola-kos/{$adminKos->id}")->assertForbidden();
        $this->assertNotSame('Dicuri', $adminKos->fresh()->nama);
        $this->assertDatabaseHas('kos', ['id' => $adminKos->id]);
    }

    public function test_admin_can_edit_any_kos(): void
    {
        $admin = User::where('email', 'admin@demo.local')->firstOrFail();
        $kos = Kos::where('user_id', User::where('email', 'pemilik@demo.local')->first()->id)->firstOrFail();

        $this->actingAs($admin)->put("/kelola-kos/{$kos->id}", $this->kosData([
            'nama' => $kos->nama, 'harga_sewa' => 1234567,
        ]))->assertRedirect(route('kos.manage'));
        $this->assertSame(1234567, $kos->fresh()->harga_sewa);
    }

    public function test_pencari_cannot_manage_kos_and_guest_is_redirected(): void
    {
        // Tamu diarahkan ke login (dicek dulu, sebelum actingAs mengunci user).
        $this->get('/kelola-kos')->assertRedirect('/login');

        $pencari = User::where('email', 'pencari@demo.local')->firstOrFail();
        $this->actingAs($pencari)->get('/kelola-kos')->assertForbidden();
        $this->actingAs($pencari)->post('/kelola-kos', $this->kosData())->assertForbidden();
    }

    public function test_kos_validation_rejects_bad_input(): void
    {
        $pemilik = User::where('email', 'pemilik@demo.local')->firstOrFail();
        $this->actingAs($pemilik)->post('/kelola-kos', $this->kosData(['area' => 'Jakarta']))
            ->assertSessionHasErrors('area');
        $this->actingAs($pemilik)->post('/kelola-kos', $this->kosData(['harga_sewa' => 1000]))
            ->assertSessionHasErrors('harga_sewa');
        $this->actingAs($pemilik)->post('/kelola-kos', $this->kosData(['luas_m2' => 1]))
            ->assertSessionHasErrors('luas_m2');
    }

    public function test_kos_can_be_created_without_luas_m2(): void
    {
        // Luas boleh kosong (tidak diketahui) — tidak boleh dipaksa/diisi karangan.
        $pemilik = User::where('email', 'pemilik@demo.local')->firstOrFail();
        $data = $this->kosData();
        unset($data['luas_m2']);

        $this->actingAs($pemilik)->post('/kelola-kos', $data)
            ->assertRedirect(route('kos.manage'));
        $kos = Kos::where('nama', 'Kos Test Baru')->firstOrFail();
        $this->assertNull($kos->luas_m2);
    }
}
