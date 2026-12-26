<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Retur Barang Titip Jual (Bakul → Mitra)
|--------------------------------------------------------------------------
| Barang yang tidak laku atau rusak di etalase Bakul dapat dikembalikan
| ke Mitra. Stok kembali ke gudang Mitra setelah Mitra menyetujui.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partnership_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('reseller_product_id')->constrained('reseller_products')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->text('reason')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete(); // Bakul
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete(); // Mitra
            $table->timestamp('decided_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['partnership_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_returns');
    }
};
