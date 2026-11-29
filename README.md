# Sistem Prediksi Harga Kos

Aplikasi web Laravel untuk memprediksi harga sewa kos bulanan di Surabaya dan
sekitarnya dengan **regresi linear sederhana yang diimplementasikan murni di PHP**
(tanpa library ML eksternal). Dibangun sebagai portfolio: Laravel + pemodelan
sederhana yang transparan (koefisien bisa dilihat di dashboard admin).

> ⚠️ **Kejujuran data:** model dilatih dari **418 listing kos asli Mamikos
> Surabaya & sekitarnya** (di-scrape 29 Nov 2026, lihat
> `data/mamikos-surabaya-418-2026-11-29.csv`). Ukuran kamar asli
> hanya untuk 40 listing; 378 sisanya memakai estimasi median per tipe
> kamar. Sampel masih terbatas dan cakupan area belum lengkap — prediksi
> adalah **estimasi kasar, bukan harga pasar pasti.**

## Fitur

- **Auth + 3 role**: `admin`, `pemilik` (pemilik kos), `pencari`. Registrasi
  publik hanya untuk pencari/pemilik. Verifikasi email dengan mail driver
  `log` — link verifikasi tercatat di `storage/logs/laravel.log`.
- **CRUD data kos**: nama, area, kecamatan, tipe kamar, luas (m², opsional —
  boleh kosong bila tidak diketahui), fasilitas
  (AC, kamar mandi dalam, WiFi, parkir, dapur, laundry), harga sewa/bulan.
  Pemilik hanya boleh mengelola kos miliknya; admin boleh mengelola semua.
- **Prediksi harga**: form input area + tipe kamar + luas kamar (m², wajib —
  contoh: 3 × 3 m = 9) + fasilitas (AC, kamar mandi dalam, WiFi) → prediksi
  harga, rentang wajar ±15%, dan faktor yang paling menaikkan harga
  (kontribusi fitur terbesar). Prediksi tidak pernah negatif (min.
  Rp100.000). Bila luas tidak diisi (hanya mungkin lewat API langsung,
  form selalu wajib), dipakai median luas per tipe kamar.
- **Dashboard perbandingan**: harga aktual vs harga prediksi tiap kos, label
  **underpriced** (di bawah prediksi −5%), **wajar** (±5%), **overpriced**
  (di atas prediksi +5%), filter area / rentang harga / status, sorting.
- **Pencari**: simpan kos favorit, lihat riwayat prediksinya sendiri.
- **Admin**: kelola semua kos, lihat akurasi model (**MAE data uji** dan
  **MAE data latih** — lihat "Cara Kerja Model"), tombol **retrain** (latih
  ulang koefisien dari data kos di database), lihat koefisien model dan
  audit log.
- **Keamanan & ketertelusuran**: validasi input, transaksi DB untuk operasi
  tulis penting, middleware role, audit log append-only (siapa, aksi apa, kapan).

## Cara Menjalankan

Persyaratan: PHP 8.5, Composer 2, SQLite (tanpa build JS — Blade + CSS murni).

```bash
cd ~/workspace/prediksi-harga-kos
composer install
cp .env.example .env        # bila .env belum ada
php artisan key:generate
php artisan migrate --seed  # atau: php artisan migrate:fresh --seed
php artisan serve           # http://127.0.0.1:8000
```

Jalankan test:

```bash
php artisan test
```

## Akun Demo

Password semua akun demo: **`demo1234`** (semua sudah terverifikasi email).

| Role    | Email                 | Keterangan                          |
|---------|-----------------------|-------------------------------------|
| Admin   | `admin@demo.local`    | Kelola semua kos, retrain, audit log |
| Pemilik | `pemilik@demo.local`  | Pemilik semua kos seed (418 listing Mamikos) |
| Pencari | `pencari@demo.local`  | Punya 3 favorit & 3 riwayat prediksi |

## Sumber Data: 418 Listing Mamikos Surabaya & Sekitarnya (29 Nov 2026)

File: `data/mamikos-surabaya-418-2026-11-29.csv` — 418 listing kos dari
Mamikos, gabungan 3 batch (dibangun dengan `data/build_merged_csv.py`,
dapat dijalankan ulang untuk verifikasi):

1. **178 listing tahap 1+2** (38 + 140, sort harga termahal dulu),
   40 di antaranya dilengkapi data halaman detail. File arsip:
   `data/mamikos-surabaya-178-detail-2026-11-29.csv`,
   `data/mamikos-surabaya-178-2026-11-29.csv`,
   `data/mamikos-surabaya-2026-11-29.csv`.
2. **43 listing baru dari batch 179–241** (`data/batch-179-241-raw.txt`,
   sort harga termahal dulu) — **20 duplikat nama dibuang** (mis. Kost
   Aurora House, Kost Marama Tipe B, Kost Shelia UPN Tipe A sudah ada di
   178). Dedup berdasarkan nama yang dinormalisasi (huruf kecil, spasi
   diseragamkan).
3. **197 listing baru dari batch termurah** (`data/batch-termurah-198-raw.txt`,
   sort harga termurah dulu, Rp125.000–Rp450.000) — **1 duplikat dibuang**
   (Kost Ibu Titin Tipe A sudah masuk lewat batch 2, diambil sekali saja).

Kolom: nama, kecamatan, region (area), tipe kamar, harga/bulan, AC, kamar
mandi dalam, WiFi, parkir, dapur, laundry, ukuran kamar, `size_source`
(`detail` / `estimated_median`).

**Cakupan:** 171 listing Surabaya Timur, 103 Surabaya Barat, 99 Surabaya
Pusat, 43 Surabaya Selatan, 1 Gresik (Kebomas), 1 Sidoarjo (Gedangan);
Surabaya Utara 0. Harga Rp125.000–Rp3.500.000/bulan (harga normal, bukan
diskon bulan pertama; termurah Kost Ibu Mul Tipe A di Gubeng Rp125.000,
termahal Kost Baratajaya Tipe Eksekutif Grand Deluxe Rp3.500.000). Tipe kamar: 387 Standar, 18
Deluxe, 13 Eksklusif. AC tercantum di 193 listing, kamar mandi dalam di
177, WiFi di 262 dari 418.

**Data halaman detail (40 listing):** untuk 40 listing, halaman detail
Mamikos dibuka dan dicatat ukuran kamar (panjang × lebar → m²), parkir,
dapur bersama, dan laundry (1 bila ada Mesin Cuci dan/atau R. Cuci).
Hasilnya: parkir = 1 dan dapur = 1 untuk **semua 40** (konstan — tidak
dipakai model), laundry = 1 untuk 17 dari 40 (0 berarti "tidak tercantum
di daftar fasilitas", **bukan** "tidak ada laundry").

**Imputasi ukuran (378 listing):** 378 listing yang ukurannya tidak
tercantum diisi **median ukuran per tipe kamar** dari 40 data detail:
Standar 9,0 m² (33 sampel), Deluxe 10,56 m² (5 sampel), Eksklusif 14,3 m²
(hanya 2 sampel — paling rapuh). Kolom `size_source` membedakan keduanya
(`detail` vs `estimated_median`), dan deskripsi tiap kos di aplikasi
menyebutkan asal ukurannya. Skrip pembangun CSV detail:
`data/build_detail_csv.py`; skrip penggabung: `data/build_merged_csv.py`.

**Aturan pemetaan (diterapkan saat konversi baris mentah ke CSV):**

- **Region dari kecamatan** — Timur: Sukolilo, Rungkut, Mulyorejo,
  Tambaksari, Tenggilis Mejoyo, Gunung Anyar, Kenjeran. Barat: Dukuh Pakis,
  Lakarsantri, Sambikerep, Suko Manunggal, Wiyung, Tandes, Karangpilang,
  Benowo, Pakal, **Asem Rowo** (koreksi: Asem Rowo = Barat, bukan Selatan).
  Pusat: Gubeng, Sawahan, Simokerto, Tegalsari, Genteng, Bubutan, Pabean
  Cantikan, Semampir, Krembangan, Bulak. Selatan: Wonocolo, Wonokromo,
  Gayungan, Jambangan. Sidoarjo: Gedangan. Gresik: Kebomas.
- **Tipe kamar dari nama** — Eksklusif bila nama mengandung "Eksklusif",
  "VVIP", "Premium", atau "Vip"; Deluxe bila mengandung "Deluxe",
  "Executive", atau "Superior"; selain itu Standar. "Tipe A/B/C/D/E" di
  nama **bukan** tipe kamar model dan diabaikan.
- **"Tidak" di kartu listing** berarti "tidak tercantum di kartu", bukan
  fakta tidak ada — berlaku untuk AC, kamar mandi dalam, dan WiFi.

**Kolom yang tidak tersedia (jujur dicatat, tidak dikarang):**

- **Ukuran kamar** asli hanya untuk 40 listing (halaman detail). 378
  sisanya memakai estimasi median per tipe kamar (lihat "Imputasi ukuran"
  di atas) — bukan ukuran sebenarnya. Karena 378 dari 418 ukuran hanya
  punya 3 nilai berbeda, sinyal luas di model **lemah** (hampir kolinear
  dengan tipe kamar).
- **Parkir/dapur** diketahui hanya untuk 40 listing detail — dan di
  ke-40-nya nilainya 1 (konstan), jadi tidak ada informasi untuk dipelajari.
  Untuk 378 sisanya kosong = tidak diketahui. Keduanya **tidak dipakai**
  sebagai fitur model.
- **Laundry** diketahui hanya untuk 40 listing detail (17 ada, 23 tidak
  tercantum). Untuk 378 sisanya kosong = tidak diketahui. Laundry
  **tidak dipakai** sebagai fitur model — diuji dan ditolak: menambahkannya
  memang menurunkan MAE latih ke Rp290.007, tapi koefisien luas membalik
  jadi negatif (−Rp3.672/m², kamar lebih besar jadi lebih murah — jelas
  salah) dan koefisien laundry membengkak (+Rp351.370). Penyebabnya:
  laundry=1 hanya menandai 17 kos detail yang kebetulan mahal, sementara
  378 baris lain dipaksa 0 padahal tidak diketahui. Sinyal palsu.
- **Area tanpa data:** Surabaya Utara tidak ada satu pun listing;
  Sidoarjo dan Gresik masing-masing hanya 1 listing (Kost Lumintu Tipe A
  di Gedangan Rp400.000; Kost Ibu Titin Tipe A di Kebomas Rp425.000).
  Prediksi untuk ketiga area itu tidak berdasar data (koefisien dummy-nya
  ~0, atau dari 1 sampel saja) dan tidak bisa diandalkan.

## Cara Kerja Model

Regresi linear dengan 13 fitur:

```
harga = intercept
      + β_luas × luas kamar (m²)
      + β_area × dummy area (6 dummy; baseline: Surabaya Pusat)
      + β_tipe × dummy tipe kamar (Deluxe, Eksklusif; baseline: Standar)
      + β_ac × AC + β_km × kamar mandi dalam + β_wifi × WiFi
```

- Diselesaikan dengan **persamaan normal + ridge sangat kecil**
  (λ = 1e-6, tidak pada intercept) via **eliminasi Gauss dengan partial
  pivoting** — lihat `app/Services/PriceModel.php`.
- Koefisien hasil latih disimpan di tabel `model_coefficients`, metriknya
  (MAE/RMSE latih **dan** uji, jumlah sampel latih/uji, waktu latih) di
  `model_metrics`.
- Prediksi dibulatkan ke kelipatan Rp5.000 dan diklem ke minimum Rp100.000.
- Rentang wajar = prediksi ±15%. Kontribusi fitur = koefisien × nilai fitur,
  diurutkan dari yang terbesar.

### Evaluasi latih/uji yang jujur (train/test split 80/20)

Dataset dibagi **deterministik** berdasarkan hash nama kos (crc32 dari nama
yang dinormalisasi; 20% terkecil jadi data uji — lihat
`PriceModel::splitRows()`), sehingga pembagiannya stabil antar retrain
dan tidak tergantung urutan baris. **Model hanya dilatih dari 80% data
latih**; MAE/RMSE dilaporkan terpisah untuk data latih dan data uji.
MAE data uji adalah ukuran akurasi yang jujur — MAE data latih selalu
lebih optimistis karena model sudah "melihat" data itu saat melatih.
Kedua angka tampil di beranda dan dashboard admin.

### Akurasi (hasil `migrate:fresh --seed`, 29 Nov 2026)

- **MAE data uji Rp229.420, RMSE uji Rp359.008** (94 kos uji).
  **MAE data latih Rp211.476, RMSE latih Rp309.647** (324 kos latih).
  Selisih latih vs uji kecil (Rp211 ribu vs Rp229 ribu) — tidak ada
  overfitting berat.
- Dibanding model 178 data sebelumnya (MAE Rp306.895, dihitung pada data
  latih yang sama), MAE membaik cukup besar. Penyebabnya sebagian besar
  adalah **batch termurah**: 197 listing Rp125.000–Rp450.000 membentuk
  klaster harga rendah yang mudah dipisahkan (sebagian besar tanpa AC/
  WiFi), jadi model lebih mudah "menebak" kelompok ini. Perbaikan ini
  nyata, tapi jangan dibaca sebagai "model kini memahami harga dengan
  baik" — lihat koefisien AC di bawah.
- Dibanding MAE Rp194.811 / RMSE Rp243.935 pada 38 data dan MAE
  **Rp53.803 / RMSE Rp66.835** pada 60 data contoh sintetis — data sintetis
  mengikuti rumus, jadi mudah diprediksi; data riil berisik dan heterogen
  (7 area, 33 kecamatan, rentang harga Rp125.000–Rp3.500.000), dan
  beberapa fitur hampir tidak bervariasi (WiFi ada di 262 dari 418
  listing; AC hanya ada di 193 dari 418).

Koefisien hasil latih 418 data (baseline: Surabaya Pusat, Standar, tanpa
AC/KMD/WiFi — intercept Rp82.708): luas **+Rp36.621/m²**, Timur −Rp47.039,
Barat −Rp37.152, Selatan −Rp212.932, Deluxe +Rp276.922, Eksklusif
+Rp622.393, AC **+Rp963.010**, kamar mandi dalam +Rp178.313, WiFi
+Rp198.071; Utara 0 (tanpa data), Sidoarjo −Rp12.293 dan Gresik
−Rp363.676 (masing-masing dari 1 sampel — tidak bermakna).
Yang masih aneh dan harus dibaca dengan hati-hati: **koefisien AC
(+Rp963.010) sangat besar** — AC hanya ada di 193 dari 418 listing dan
hampir semua listing termurah (batch Rp125–450 ribu) tidak ber-AC, jadi
"tanpa AC" di data ini lebih tepat dibaca sebagai "kos murah" daripada
efek AC itu sendiri. Koefisien Eksklusif (+Rp622.393) juga besar karena
hanya 13 sampel yang didominasi listing termahal. Luas naik dari
+Rp7.956/m² (178 data) menjadi +Rp36.621/m² — masuk akal secara arah,
tapi ingat 378 dari 418 ukuran adalah estimasi median, jadi angka ini
pun masih rapuh.

### Batasan (penting)

1. **Area belum lengkap.** Empat area Surabaya ter-cover (Timur 171,
   Barat 103, Pusat 99, Selatan 43), tapi Surabaya Utara 0 sampel,
   Sidoarjo dan Gresik masing-masing 1 sampel — prediksi untuk ketiganya
   tidak berdasar data.
2. **Ukuran kamar sebagian besar estimasi.** Hanya 40 dari 418 ukuran
   yang asli (halaman detail); 378 sisanya median per tipe kamar (Standar
   9,0 / Deluxe 10,56 / Eksklusif 14,3 m² — median Eksklusif hanya dari 2
   sampel). Model tidak bisa membedakan dua kos satu tipe yang luas
   sebenarnya berbeda, karena keduanya memakai median yang sama. Jalan
   perbaikan yang realistis: buka halaman detail untuk lebih banyak
   listing, lalu retrain.
3. **Tanpa fitur parkir/dapur/laundry.** Parkir/dapur konstan (ada di
   semua 40 sampel detail) dan laundry hanya diketahui untuk 40 listing —
   efek ketiganya tidak terukur dari data ini (laundry sempat diuji dan
   ditolak karena sinyal palsu — lihat "Kolom yang tidak tersedia").
4. **Koefisien AC tercampur dengan klaster harga murah.** Batch termurah
   (197 listing Rp125–450 ribu) sebagian besar tanpa AC, sehingga
   koefisien AC (+Rp963.010) lebih mencerminkan "kelompok kos murah"
   daripada nilai AC itu sendiri. Jangan pakai koefisien ini untuk
   menyimpulkan "pasang AC menaikkan harga Rp963 ribu".
5. **Model linear & kecil.** 418 sampel untuk 13 parameter; tidak ada
   interaksi antar fitur (mis. AC di area mahal), tidak ada fitur lokasi
   detail (jarak kampus/mall), kondisi bangunan, atau tahun.
6. **Prediksi ≠ rekomendasi harga.** Selalu cek harga pasar langsung sebelum
   memutuskan sewa atau menetapkan harga.
7. **Seeder lama tidak lagi dipakai.** `database/seeders/KosSeeder.php`
   (60 kos sintetis dari rumus) dipertahankan hanya sebagai referensi;
   dataset latih utama adalah `MamikosSurabayaSeeder` dari CSV di atas.
   Bila dataset diperbesar (mis. scraping lanjutan), tambah baris ke CSV
   lalu jalankan retrain dari dashboard admin — tanpa ubah kode model.

## Struktur Proyek (file utama)

```
app/Services/PriceModel.php     # regresi linear murni PHP + perbandingan harga
app/Models/Kos.php              # kos + konstanta area/tipe/fasilitas
app/Models/{User,Favorite,Prediction,AuditLog,ModelCoefficient,ModelMetric}.php
app/Http/Controllers/           # Auth, Home (perbandingan), Kos (CRUD),
                                # Prediction, Favorite, Admin (retrain, audit)
app/Http/Middleware/EnsureRole.php
database/migrations/            # users+role, kos, model_*, favorites/predictions/audit_logs,
                                # nullable luas, size_source (asal ukuran)
database/seeders/               # DatabaseSeeder (akun demo), MamikosSurabayaSeeder
                                # (418 listing CSV + latih model 80/20), KosSeeder (lama, sintetis)
data/mamikos-surabaya-418-2026-11-29.csv  # dataset latih (40 ukuran
                                # detail + 378 estimasi median) + build_merged_csv.py
                                # (penggabung 3 batch + dedup) + build_detail_csv.py
resources/views/                # Blade + CSS murni (layouts/app, home, kos,
                                # prediksi, favorit, admin, auth)
routes/web.php
tests/Unit/PriceModelTest.php   # solver Gauss, recovery koefisien, clamp, compare
tests/Feature/                  # Prediction, KosCrud (otorisasi), Comparison, AdminAndAuth
```

## Stack

PHP 8.5.13 · Laravel 13.44.1 · SQLite · Blade + CSS murni (tanpa build JS) ·
PHPUnit 12 · tanpa paket ML eksternal · tanpa Laravel Boost.
