<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('model_metrics', function (Blueprint $table) {
            // MAE/RMSE pada 20% data uji (yang tidak dipakai melatih).
            // 'mae'/'rmse' yang lama tetap berarti MAE/RMSE data latih.
            $table->double('test_mae')->nullable()->after('rmse');
            $table->double('test_rmse')->nullable()->after('test_mae');
            $table->unsignedInteger('n_train')->nullable()->after('n_samples');
            $table->unsignedInteger('n_test')->nullable()->after('n_train');
        });
    }

    public function down(): void
    {
        Schema::table('model_metrics', function (Blueprint $table) {
            $table->dropColumn(['test_mae', 'test_rmse', 'n_train', 'n_test']);
        });
    }
};
