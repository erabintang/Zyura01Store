<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Tabel Kemitraan ZYURA01 Store
|--------------------------------------------------------------------------
| partnerships, partnership_agreements, distributions, reseller_products,
| stock_movements
|
| Alur kemitraan:
| Bakul mengajukan → Mitra setujui → Bakul setujui perjanjian → AKTIF
*/

return new class extends Migration
{
    public function up(): void
    {
        // ----------------------------------------------------------------
        // Kemitraan Mitra ↔ Bakul
        // ----------------------------------------------------------------
        Schema::create('partnerships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('umkm_profile_id')->constrained('umkm_profiles')->cascadeOnDelete();
            $table->foreignId('bakul_user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', [
                'pending',      // Bakul mengajukan, menunggu Mitra
                'approved',     // Mitra setuju, menunggu Bakul setujui perjanjian
                'active',       // Kedua pihak setuju — KEMITRAAN AKTIF
                'rejected',     // Mitra menolak
                'suspended',    // Admin menangguhkan
                'terminated',   // Diakhiri salah satu pihak
            ])->default('pending');
            $table->text('notes')->nullable();              // catatan dari Mitra/Admin
            $table->text('rejection_reason')->nullable();
            $table->timestamp('mitra_approved_at')->nullable();
            $table->timestamp('bakul_approved_at')->nullable();   // kapan Bakul setujui perjanjian
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('terminated_at')->nullable();
            $table->timestamps();

            $table->unique(['umkm_profile_id', 'bakul_user_id']); // satu relasi per pasang
            $table->index(['umkm_profile_id', 'status']);
            $table->index(['bakul_user_id', 'status']);
        });

        // ----------------------------------------------------------------
        // Versi perjanjian kemitraan (disimpan agar histori terjaga)
        // ----------------------------------------------------------------
        Schema::create('partnership_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partnership_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->longText('content');                   // isi perjanjian HTML/teks
            $table->boolean('mitra_signed')->default(false);
            $table->boolean('bakul_signed')->default(false);
            $table->timestamp('mitra_signed_at')->nullable();
            $table->timestamp('bakul_signed_at')->nullable();
            $table->boolean('is_current')->default(true);  // hanya satu yang current per kemitraan
            $table->timestamps();

            $table->index(['partnership_id', 'is_current']);
        });

        // ----------------------------------------------------------------
        // Distribusi / penyerahan produk dari Mitra ke Bakul
        // ----------------------------------------------------------------
        Schema::create('distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partnership_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('price_option_id')->nullable()->constrained('price_options')->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('base_price_snapshot', 14, 2);  // snapshot harga dasar saat serah
            $table->decimal('sell_price_snapshot', 14, 2);  // snapshot harga jual saat serah
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'cancelled'])->default('confirmed');
            $table->timestamps();

            $table->index(['partnership_id', 'product_id']);
        });

        // ----------------------------------------------------------------
        // Stok Bakul per produk (saldo stok yang diterima dan terjual)
        // ----------------------------------------------------------------
        Schema::create('reseller_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partnership_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('price_option_id')->nullable()->constrained('price_options')->nullOnDelete();
            $table->unsignedInteger('stock_available')->default(0);  // stok sisa Bakul
            $table->unsignedInteger('stock_sold')->default(0);       // stok terjual
            $table->unsignedInteger('stock_total')->default(0);      // total diterima
            $table->boolean('is_listed')->default(true);             // tampil di etalase atau tidak
            $table->timestamps();

            $table->unique(['partnership_id', 'product_id']);
            $table->index(['partnership_id', 'is_listed']);
        });

        // ----------------------------------------------------------------
        // Jejak mutasi stok (audit trail semua perubahan stok)
        // ----------------------------------------------------------------
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('partnership_id')->nullable()->constrained()->nullOnDelete();
            // orders dibuat pada migrasi berikutnya → simpan id tanpa FK di sini,
            // relasinya dijaga di service layer.
            $table->unsignedBigInteger('order_id')->nullable();
            $table->foreignId('distribution_id')->nullable()->constrained('distributions')->nullOnDelete();
            $table->enum('type', [
                'in_mitra',         // Mitra tambah stok
                'out_distribution', // Mitra kirim ke Bakul
                'in_return',        // Bakul kembalikan ke Mitra
                'out_sale',         // Bakul jual ke Pembeli
                'adjustment',       // Koreksi manual
            ]);
            $table->integer('quantity');   // positif = masuk, negatif = keluar
            $table->string('actor_type', 20)->default('system'); // system|mitra|bakul|admin
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'type', 'created_at']);
            $table->index(['partnership_id', 'created_at']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('reseller_products');
        Schema::dropIfExists('distributions');
        Schema::dropIfExists('partnership_agreements');
        Schema::dropIfExists('partnerships');
    }
};
