<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Penjualan Luar Website (WhatsApp / tunai)
|--------------------------------------------------------------------------
| Bakul mencatat penjualan yang terjadi di luar website. Stok etalase
| berkurang dan kewajiban harga dasar ke Mitra ikut tercatat di setoran.
| Relasi ke user/produk dijaga di service (tanpa foreign key agar migrasi
| tetap ringan di MariaDB portabel).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offline_sales', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bakul_user_id');
            $table->unsignedBigInteger('partnership_id');
            $table->unsignedBigInteger('umkm_profile_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('reseller_product_id');
            $table->unsignedInteger('quantity');
            $table->decimal('sell_price', 14, 2);   // harga jual per unit
            $table->decimal('base_price', 14, 2);   // harga dasar Mitra per unit (snapshot)
            $table->decimal('total_sale', 14, 2);
            $table->decimal('total_base', 14, 2);
            $table->string('channel', 30)->default('whatsapp'); // whatsapp | tunai | lainnya
            $table->string('buyer_name', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('sold_at');
            $table->timestamps();

            $table->index('bakul_user_id');
            $table->index('partnership_id');
            $table->index('umkm_profile_id');
            $table->index('product_id');
            $table->index(['bakul_user_id', 'sold_at']);
            $table->index(['umkm_profile_id', 'sold_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_sales');
    }
};
