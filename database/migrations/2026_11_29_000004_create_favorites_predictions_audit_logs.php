<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kos_id')->constrained('kos')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'kos_id']);
        });

        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('area');
            $table->decimal('luas_m2', 5, 2);
            $table->boolean('ac')->default(false);
            $table->boolean('kamar_mandi_dalam')->default(false);
            $table->boolean('wifi')->default(false);
            $table->boolean('parkir')->default(false);
            $table->boolean('dapur')->default(false);
            $table->boolean('laundry')->default(false);
            $table->unsignedInteger('predicted_price');
            $table->unsignedInteger('min_price');
            $table->unsignedInteger('max_price');
            $table->json('top_factors')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('object_type')->nullable();
            $table->unsignedBigInteger('object_id')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('result')->default('ok');
            $table->string('ip')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('predictions');
        Schema::dropIfExists('favorites');
    }
};
