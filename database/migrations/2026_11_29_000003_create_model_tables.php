<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_coefficients', function (Blueprint $table) {
            $table->id();
            $table->string('feature')->unique();
            $table->double('coefficient');
            $table->timestamps();
        });
        Schema::create('model_metrics', function (Blueprint $table) {
            $table->id();
            $table->double('mae');
            $table->double('rmse');
            $table->unsignedInteger('n_samples');
            $table->timestamp('trained_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_metrics');
        Schema::dropIfExists('model_coefficients');
    }
};
