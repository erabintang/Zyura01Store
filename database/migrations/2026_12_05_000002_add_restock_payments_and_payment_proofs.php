<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Pembayaran Restock & Bukti Pembayaran Ganda
|--------------------------------------------------------------------------
| 1. restock_payments: Bakul membayar nilai dasar barang ke Mitra sebelum
|    stok dikirim. Stok baru masuk ke etalase Bakul setelah Mitra
|    memverifikasi pembayaran tersebut.
| 2. payment_confirmations: pembeli wajib mengunggah dua bukti
|    (bukti transfer + screenshot) dan mengisi pernyataan akhir.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restock_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restock_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paid_by')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 50)->nullable();
            $table->string('proof_file');
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['restock_request_id', 'status']);
        });

        Schema::table('payment_confirmations', function (Blueprint $table) {
            $table->string('proof_file_2')->nullable()->after('proof_file');
            $table->text('buyer_statement')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('payment_confirmations', function (Blueprint $table) {
            $table->dropColumn(['proof_file_2', 'buyer_statement']);
        });

        Schema::dropIfExists('restock_payments');
    }
};
