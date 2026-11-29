<?php

namespace Database\Seeders;

use App\Models\Kos;
use App\Models\User;
use App\Services\PriceModel;
use Illuminate\Database\Seeder;

/**
 * Dataset latih utama: 418 listing kos Surabaya & sekitarnya ASLI dari Mamikos,
 * di-scrape 29 Nov 2026, disimpan di data/mamikos-surabaya-418-2026-11-29.csv.
 * Gabungan 3 batch (dibangun dengan data/build_merged_csv.py):
 * - 178 listing tahap 1+2 (38 + 140), 40 di antaranya dilengkapi data
 *   halaman detail (ukuran, parkir, dapur, laundry).
 * - 43 listing baru dari batch 179-241 (sort harga termahal dulu);
 *   20 duplikat nama dibuang.
 * - 197 listing baru dari batch termurah (Rp125.000–Rp450.000);
 *   1 duplikat dibuang (Kost Ibu Titin Tipe A, sudah masuk lewat batch 2).
 * Dedup berdasarkan nama yang dinormalisasi (huruf kecil, spasi diseragamkan).
 *
 * KEJUJURAN DATA — jangan dilanggar:
 * - Ukuran kamar ASLI hanya untuk 40 listing yang halaman detailnya dibuka
 *   (kolom size_source=detail). 378 sisanya diisi MEDIAN ukuran per tipe
 *   kamar dari 40 data detail itu (Standar 9,0 / Deluxe 10,56 /
 *   Eksklusif 14,3 m²; size_source=estimated_median). Median Eksklusif
 *   hanya dari 2 sampel — paling rapuh. Kolom luas_m2 di DB selalu terisi
 *   untuk listing seed (tidak ada null lagi), tapi asal nilainya tercatat
 *   di size_source dan dijelaskan di deskripsi kos.
 * - Parkir/dapur: di 40 sampel detail nilainya 1 untuk SEMUA listing
 *   (konstan) — disimpan apa adanya, TIDAK dipakai sebagai fitur model.
 *   Untuk 378 listing lain nilainya kosong = TIDAK DIKETAHUI.
 * - Laundry: 17 dari 40 detail = 1, 23 = 0 — tapi 0 berarti "tidak
 *   tercantum di daftar fasilitas", BUKAN "tidak ada laundry". Untuk
 *   378 listing lain kosong = tidak diketahui. Laundry TIDAK dipakai
 *   sebagai fitur model (diuji: membuat koefisien luas jadi negatif —
 *   lihat docblock PriceModel).
 * - "Tidak" pada AC/kamar mandi dalam/WiFi di kartu listing berarti
 *   "tidak tercantum di kartu", bukan fakta tidak ada.
 * - Harga adalah harga normal per bulan (bukan harga diskon bulan pertama).
 *   Rentang Rp125.000–Rp3.500.000 (batch termurah menarik harga ke bawah).
 * - Cakupan area: Surabaya Timur (171), Barat (103), Pusat (99), Selatan (43),
 *   Gresik (1: Kebomas), Sidoarjo (1: Gedangan). Surabaya Utara 0 sampel;
 *   Sidoarjo/Gresik praktis tanpa data — prediksi untuk area tersebut
 *   tidak berdasar data dan tidak bisa diandalkan (koefisien dummy-nya ~0).
 * - Pemetaan region dari kecamatan dan tipe kamar dari nama didokumentasikan
 *   di README (aturan: Eksklusif bila nama mengandung Eksklusif/VVIP/
 *   Premium/Vip; Deluxe bila Deluxe/Executive/Superior; selainnya Standar;
 *   "Tipe A/B/C/D/E" di nama BUKAN tipe kamar model dan diabaikan).
 *   Koreksi: Asem Rowo = Surabaya Barat (bukan Selatan).
 *
 * EVALUASI: model dilatih hanya dari 80% data (split deterministik
 * berdasarkan hash nama, lihat PriceModel::trainWithSplit); MAE data uji
 * (20%) dilaporkan terpisah sebagai ukuran akurasi yang jujur.
 *
 * Seeder lama KosSeeder (60 kos sintetis dari rumus) tidak lagi dipakai
 * sebagai dataset latih; file-nya dipertahankan hanya sebagai referensi.
 */
class MamikosSurabayaSeeder extends Seeder
{
    public const CSV_PATH = 'data/mamikos-surabaya-418-2026-11-29.csv';

    public function run(): void
    {
        $pemilik = User::where('email', 'pemilik@demo.local')->firstOrFail();
        $path = base_path(self::CSV_PATH);

        if (! is_file($path)) {
            throw new \RuntimeException('File dataset tidak ditemukan: '.self::CSV_PATH);
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);
        if ($header === false) {
            throw new \RuntimeException('CSV dataset kosong: '.self::CSV_PATH);
        }

        $count = 0;
        $withDetailSize = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $d = array_combine($header, $row);
            if ($d === false || empty($d['name'])) continue;

            $area = trim($d['region']);
            if (! in_array($area, Kos::AREAS, true)) {
                throw new \RuntimeException('Region CSV di luar daftar area: '.$area);
            }
            $tipe = trim($d['room_type']);
            if (! in_array($tipe, Kos::TIPE_KAMAR, true)) {
                throw new \RuntimeException('Tipe kamar CSV di luar daftar: '.$tipe);
            }

            $size = $d['size_m2'] === '' || $d['size_m2'] === null ? null : (float) $d['size_m2'];
            $sizeSource = $d['size_source'] ?? null;
            if ($sizeSource === 'detail') $withDetailSize++;
            if ($size === null) {
                throw new \RuntimeException('CSV detail harus punya luas untuk semua baris: '.$d['name']);
            }

            // Parkir/dapur/laundry: nilai kosong = tidak tercantum, bukan tidak ada.
            // Disimpan apa adanya, tapi dicatat di deskripsi agar tidak disalahartikan.
            $unlisted = [];
            foreach (['parking' => 'parkir', 'kitchen' => 'dapur', 'laundry' => 'laundry'] as $csv => $label) {
                if (($d[$csv] ?? '') === '' || (int) $d[$csv] === 0) $unlisted[] = $label;
            }

            $deskripsi = 'Listing Mamikos (diambil 29 Nov 2026), harga normal per bulan. '
                .($sizeSource === 'detail'
                    ? 'Ukuran kamar dari halaman detail: '.$size.' m².'
                    : 'Ukuran kamar estimasi (median per tipe kamar dari 40 data detail): '.$size.' m².')
                .($unlisted !== []
                    ? ' Fasilitas '.implode(', ', $unlisted).' tidak tercantum di listing (bukan berarti tidak ada).'
                    : '');

            Kos::create([
                'user_id' => $pemilik->id,
                'nama' => trim($d['name']),
                'area' => $area,
                'kecamatan' => trim($d['kecamatan']),
                'tipe_kamar' => $tipe,
                'luas_m2' => $size,
                'size_source' => $sizeSource,
                'ac' => (bool) (int) $d['ac'],
                'kamar_mandi_dalam' => (bool) (int) $d['bathroom_inside'],
                'wifi' => (bool) (int) $d['wifi'],
                'parkir' => ($d['parking'] ?? '') === '' ? false : (bool) (int) $d['parking'],
                'dapur' => ($d['kitchen'] ?? '') === '' ? false : (bool) (int) $d['kitchen'],
                'laundry' => ($d['laundry'] ?? '') === '' ? false : (bool) (int) $d['laundry'],
                'harga_sewa' => (int) $d['price'],
                'alamat' => trim($d['kecamatan']).', '.$area,
                'deskripsi' => $deskripsi,
            ]);
            $count++;
        }
        fclose($handle);

        $this->command->info(sprintf(
            'Memuat %d listing Mamikos Surabaya (ukuran detail: %d, estimasi median: %d).',
            $count, $withDetailSize, $count - $withDetailSize
        ));

        // Latih model dari data asli (80% latih / 20% uji), simpan koefisien + metrik.
        $result = PriceModel::trainFromDatabase();
        $this->command->info(sprintf(
            'Model dilatih dari %d kos (%d latih, %d uji): MAE latih Rp%s, MAE uji Rp%s, RMSE uji Rp%s.',
            $result['n'], $result['n_train'], $result['n_test'],
            number_format($result['mae'], 0, ',', '.'),
            number_format($result['test_mae'], 0, ',', '.'),
            number_format($result['test_rmse'], 0, ',', '.')
        ));
    }
}
