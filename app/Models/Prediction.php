<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prediction extends Model
{
    protected $fillable = [
        'user_id', 'area', 'tipe_kamar', 'luas_m2',
        'ac', 'kamar_mandi_dalam', 'wifi', 'parkir', 'dapur', 'laundry',
        'predicted_price', 'min_price', 'max_price', 'top_factors',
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
            'predicted_price' => 'integer',
            'min_price' => 'integer',
            'max_price' => 'integer',
            'top_factors' => 'array',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
