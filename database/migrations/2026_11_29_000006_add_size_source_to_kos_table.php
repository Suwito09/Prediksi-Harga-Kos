<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Asal ukuran kamar di tabel kos: 'detail' (tercantum di halaman
     * detail Mamikos) atau 'estimated_median' (diisi median ukuran per
     * tipe kamar dari 40 listing detail). Kos yang dibuat user lewat
     * form CRUD tidak punya asal ukuran (null) — luasnya opsional.
     */
    public function up(): void
    {
        Schema::table('kos', function (Blueprint $table) {
            $table->string('size_source', 20)->nullable()->after('luas_m2');
        });
    }

    public function down(): void
    {
        Schema::table('kos', function (Blueprint $table) {
            $table->dropColumn('size_source');
        });
    }
};
