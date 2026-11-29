<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModelCoefficient extends Model
{
    protected $fillable = ['feature', 'coefficient'];
    public $timestamps = true;
}
