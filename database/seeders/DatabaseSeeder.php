<?php

namespace Database\Seeders;

use App\Models\Favorite;
use App\Models\Kos;
use App\Models\Prediction;
use App\Models\User;
use App\Services\PriceModel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun demo (semua terverifikasi email, password: demo1234).
        User::create([
            'name' => 'Admin Demo', 'email' => 'admin@demo.local',
            'password' => Hash::make('demo1234'), 'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        User::create([
            'name' => 'Pemilik Demo', 'email' => 'pemilik@demo.local',
            'password' => Hash::make('demo1234'), 'role' => 'pemilik',
            'email_verified_at' => now(),
        ]);
        User::create([
            'name' => 'Pencari Demo', 'email' => 'pencari@demo.local',
            'password' => Hash::make('demo1234'), 'role' => 'pencari',
            'email_verified_at' => now(),
        ]);

        // Dataset latih utama: 178 listing asli Mamikos Surabaya (29 Nov 2026).
        // Seeder lama KosSeeder (60 kos sintetis) tidak lagi dipakai.
        $this->call(MamikosSurabayaSeeder::class);

        // Contoh favorit + riwayat prediksi untuk akun pencari demo.
        $pencari = User::where('email', 'pencari@demo.local')->firstOrFail();
        foreach (Kos::orderBy('harga_sewa')->take(3)->get() as $kos) {
            Favorite::create(['user_id' => $pencari->id, 'kos_id' => $kos->id]);
        }
        foreach ([
            ['area' => 'Surabaya Timur', 'tipe_kamar' => 'Standar', 'luas_m2' => 9, 'ac' => true, 'wifi' => true],
            ['area' => 'Surabaya Barat', 'tipe_kamar' => 'Deluxe', 'luas_m2' => 10.56, 'kamar_mandi_dalam' => true],
            ['area' => 'Surabaya Pusat', 'tipe_kamar' => 'Eksklusif', 'luas_m2' => 14.3, 'ac' => true, 'kamar_mandi_dalam' => true, 'wifi' => true],
        ] as $input) {
            $input = array_merge([
                'tipe_kamar' => 'Standar',
                'ac' => false, 'kamar_mandi_dalam' => false, 'wifi' => false,
                'parkir' => false, 'dapur' => false, 'laundry' => false,
            ], $input);
            $r = PriceModel::predict($input);
            Prediction::create(array_merge($input, [
                'user_id' => $pencari->id,
                'predicted_price' => $r['predicted'],
                'min_price' => $r['min'],
                'max_price' => $r['max'],
                'top_factors' => array_slice($r['contributions'], 0, 3),
            ]));
        }
    }
}
