<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Permintaan Restock (Bakul → Mitra)
|--------------------------------------------------------------------------
| Alur yang benar: Bakul meminta stok ke Mitra, Mitra mengirim barang,
| stok Mitra berkurang dan stok Bakul bertambah, lalu bakul menyetor
| harga dasar barang yang dijualnya kepada Mitra.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restock_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partnership_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('price_option_id')->nullable()->constrained('price_options')->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete(); // Bakul
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete(); // Mitra
            $table->timestamp('decided_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('distribution_id')->nullable()->constrained('distributions')->nullOnDelete();
            $table->timestamps();

            $table->index(['partnership_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restock_requests');
    }
};
