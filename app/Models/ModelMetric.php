<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModelMetric extends Model
{
    protected $fillable = ['mae', 'rmse', 'test_mae', 'test_rmse', 'n_samples', 'n_train', 'n_test', 'trained_at'];

    protected function casts(): array
    {
        return ['mae' => 'float', 'rmse' => 'float', 'test_mae' => 'float', 'test_rmse' => 'float', 'n_samples' => 'integer', 'n_train' => 'integer', 'n_test' => 'integer', 'trained_at' => 'datetime'];
    }
}
