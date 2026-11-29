<?php

namespace App\Models;

use App\Services\PriceModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kos extends Model
{
    use HasFactory;

    public const AREAS = [
        'Surabaya Pusat',
        'Surabaya Timur',
        'Surabaya Barat',
        'Surabaya Selatan',
        'Surabaya Utara',
        'Sidoarjo',
        'Gresik',
    ];

    public const TIPE_KAMAR = ['Standar', 'Deluxe', 'Eksklusif'];

    public const FACILITIES = ['ac', 'kamar_mandi_dalam', 'wifi', 'parkir', 'dapur', 'laundry'];

    public const FACILITY_LABELS = [
        'ac' => 'AC',
        'kamar_mandi_dalam' => 'Kamar mandi dalam',
        'wifi' => 'WiFi',
        'parkir' => 'Parkir',
        'dapur' => 'Dapur',
        'laundry' => 'Laundry',
    ];

    protected $fillable = [
        'user_id', 'nama', 'area', 'kecamatan', 'tipe_kamar', 'luas_m2', 'size_source',
        'ac', 'kamar_mandi_dalam', 'wifi', 'parkir', 'dapur', 'laundry',
        'harga_sewa', 'alamat', 'deskripsi',
    ];

    protected function casts(): array
    {
        return [
            'luas_m2' => 'float',
            'ac' => 'boolean',
            'kamar_mandi_dalam' => 'boolean',
            'wifi' => 'boolean',
            'parkir' => 'boolean',
            'dapur' => 'boolean',
            'laundry' => 'boolean',
            'harga_sewa' => 'integer',
        ];
    }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function favorites(): HasMany { return $this->hasMany(Favorite::class); }

    /** Daftar fasilitas yang aktif, sebagai label. */
    public function facilityLabels(): array
    {
        $out = [];
        foreach (self::FACILITIES as $f) {
            if ($this->{$f}) $out[] = self::FACILITY_LABELS[$f];
        }
        return $out;
    }

    /** Data input mentah untuk model prediksi (array fitur). */
    public function toFeatures(): array
    {
        $data = [
            'area' => $this->area,
            'tipe_kamar' => $this->tipe_kamar,
            // Luas kamar dipakai model; bila null (kos buatan user tanpa
            // luas), PriceModel::vector() memakai median per tipe kamar.
            'luas_m2' => $this->luas_m2,
        ];
        // Hanya fasilitas yang dipakai model (AC, kamar mandi dalam, WiFi).
        // Parkir/dapur tidak dipakai (konstan = 1 di semua sampel detail);
        // laundry tidak dipakai (hanya diketahui untuk 40 baris detail,
        // 0 berarti "tidak tercantum" — lihat docblock PriceModel).
        foreach (PriceModel::MODEL_FACILITIES as $f) $data[$f] = (bool) $this->{$f};
        return $data;
    }
}
