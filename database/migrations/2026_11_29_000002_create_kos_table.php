<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nama');
            $table->string('area');
            $table->string('tipe_kamar');
            $table->decimal('luas_m2', 5, 2);
            $table->boolean('ac')->default(false);
            $table->boolean('kamar_mandi_dalam')->default(false);
            $table->boolean('wifi')->default(false);
            $table->boolean('parkir')->default(false);
            $table->boolean('dapur')->default(false);
            $table->boolean('laundry')->default(false);
            $table->unsignedInteger('harga_sewa');
            $table->string('alamat')->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
            $table->index(['area', 'harga_sewa']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kos');
    }
};
