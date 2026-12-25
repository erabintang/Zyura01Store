<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Migrasi Inti ZYURA01 Store
|--------------------------------------------------------------------------
| Membuat tabel inti: regions, categories, umkm_profiles, bakul_profiles,
| addresses, bank_accounts
*/

return new class extends Migration
{
    public function up(): void
    {
        // ----------------------------------------------------------------
        // Wilayah layanan (hierarkis: provinsi → kabupaten → kecamatan)
        // ----------------------------------------------------------------
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->string('name');
            $table->string('type', 20)->default('kecamatan'); // provinsi|kabupaten|kecamatan
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['parent_id', 'type']);
        });

        // ----------------------------------------------------------------
        // Kategori produk (parent → child, slugged)
        // ----------------------------------------------------------------
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->string('color', 10)->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // ----------------------------------------------------------------
        // Profil Mitra UMKM (1:1 dengan users)
        // ----------------------------------------------------------------
        Schema::create('umkm_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('business_name');
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->string('banner')->nullable();
            $table->text('description')->nullable();     // WYSIWYG
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->foreignId('region_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->string('province')->nullable();
            $table->string('city')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->decimal('rating', 3, 2)->default(5.00);
            $table->unsignedInteger('total_products')->default(0);
            $table->unsignedInteger('total_bakul')->default(0);
            $table->enum('status', ['pending', 'active', 'suspended'])->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        // ----------------------------------------------------------------
        // Profil Toko Bakul Ingser (1:1 dengan users)
        // ----------------------------------------------------------------
        Schema::create('bakul_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('store_name');
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->foreignId('region_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->string('province')->nullable();
            $table->string('city')->nullable();
            $table->decimal('rating', 3, 2)->default(5.00);
            $table->enum('status', ['pending', 'active', 'suspended'])->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        // ----------------------------------------------------------------
        // Alamat Pembeli
        // ----------------------------------------------------------------
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 50)->default('Rumah');
            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->string('province');
            $table->string('city');
            $table->string('district')->nullable();
            $table->string('postal_code', 10);
            $table->text('address');
            $table->string('latitude', 20)->nullable();
            $table->string('longitude', 20)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_primary']);
        });

        // ----------------------------------------------------------------
        // Rekening Bank (Mitra/Bakul untuk terima setoran/pembayaran)
        // ----------------------------------------------------------------
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('bank_name', 50);
            $table->string('account_number', 30);
            $table->string('account_holder');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_primary']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('bakul_profiles');
        Schema::dropIfExists('umkm_profiles');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('regions');
    }
};
