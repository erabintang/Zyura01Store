<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Reels Promosi Bakul
|--------------------------------------------------------------------------
| Video pendek ala media sosial yang hanya dapat diunggah akun Bakul.
| Setiap reels wajib punya deskripsi dan dapat menandai beberapa produk
| milik Bakul itu sendiri (etalase dari kemitraan aktif).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bakul_profile_id')->constrained('bakul_profiles')->cascadeOnDelete();
            $table->text('description');
            $table->string('video_path');
            $table->string('video_mime', 60)->nullable();
            $table->unsignedInteger('video_size')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['bakul_profile_id', 'is_active']);
        });

        Schema::create('reel_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reel_id')->constrained('reels')->cascadeOnDelete();
            $table->foreignId('reseller_product_id')->constrained('reseller_products')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['reel_id', 'reseller_product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reel_product');
        Schema::dropIfExists('reels');
    }
};
