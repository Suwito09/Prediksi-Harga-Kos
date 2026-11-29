<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dataset Mamikos (29 Nov 2026): ukuran kamar hampir selalu tidak
     * tercantum di listing, jadi luas_m2 harus boleh null — jangan diisi
     * angka karangan. Tipe kamar kini dipakai model, jadi disimpan juga
     * di tabel predictions. Kecamatan disimpan untuk konteks listing.
     */
    public function up(): void
    {
        Schema::table('kos', function (Blueprint $table) {
            $table->decimal('luas_m2', 5, 2)->nullable()->change();
            $table->string('kecamatan')->nullable()->after('area');
        });

        Schema::table('predictions', function (Blueprint $table) {
            $table->decimal('luas_m2', 5, 2)->nullable()->change();
            $table->string('tipe_kamar')->default('Standar')->after('area');
        });
    }

    public function down(): void
    {
        Schema::table('kos', function (Blueprint $table) {
            $table->dropColumn('kecamatan');
            $table->decimal('luas_m2', 5, 2)->nullable(false)->change();
        });

        Schema::table('predictions', function (Blueprint $table) {
            $table->dropColumn('tipe_kamar');
            $table->decimal('luas_m2', 5, 2)->nullable(false)->change();
        });
    }
};
