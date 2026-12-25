<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Tabel Produk ZYURA01 Store
|--------------------------------------------------------------------------
| products, product_images, product_tags, price_options
*/

return new class extends Migration
{
    public function up(): void
    {
        // ----------------------------------------------------------------
        // Produk master (milik Mitra UMKM)
        // ----------------------------------------------------------------
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('umkm_profile_id')->constrained('umkm_profiles')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->longText('description')->nullable();   // disimpan HTML dari Quill
            $table->string('short_description', 300)->nullable();
            $table->decimal('base_price', 14, 2);           // harga dasar / modal Mitra
            $table->unsignedInteger('stock_mitra')->default(0); // stok di gudang Mitra
            $table->unsignedInteger('weight')->default(500)->comment('gram');
            $table->string('condition', 20)->default('new');  // new|used
            $table->unsignedInteger('min_order')->default(1);
            $table->decimal('rating', 3, 2)->default(5.00);
            $table->unsignedInteger('review_count')->default(0);
            $table->unsignedInteger('sold_count')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('tags')->nullable();               // array tag teks
            $table->timestamps();
            $table->softDeletes();

            $table->index(['umkm_profile_id', 'is_active']);
            $table->index(['category_id', 'is_active']);
            // FULLTEXT hanya ada di MySQL/MariaDB. SQLite (database bawaan proyek)
            // memakai indeks biasa dan pencarian LIKE yang sudah dipakai aplikasi.
            if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() === 'mysql') {
                $table->fullText(['name', 'short_description']);
            }
        });

        // ----------------------------------------------------------------
        // Gambar produk (multiple)
        // ----------------------------------------------------------------
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('alt_text')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        // ----------------------------------------------------------------
        // Opsi harga yang ditetapkan Mitra untuk Bakul
        // Bakul memilih opsi ini — tidak mengetik nominal bebas.
        // ----------------------------------------------------------------
        Schema::create('price_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('label', 100);                  // misal "Harga Normal", "Harga Reseller"
            $table->decimal('sell_price', 14, 2);          // harga jual yang diperbolehkan Bakul
            $table->unsignedTinyInteger('margin_percent'); // persen margin dari base_price
            $table->boolean('is_active')->default(true);
            $table->date('valid_until')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'is_active']);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('price_options');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
    }
};
