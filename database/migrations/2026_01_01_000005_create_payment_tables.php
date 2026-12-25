<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Tabel Pembayaran & Konfirmasi ZYURA01 Store
|--------------------------------------------------------------------------
| payments, payment_confirmations, settlements, settlement_details,
| platform_fee_rules, platform_fee_transactions
|
| Alur pembayaran:
|   1. Order dibuat → status pending_payment
|   2. Pembeli upload bukti → payment_confirmations (pending)
|   3. Bakul verifikasi 1 klik → confirmed → order → waiting_confirmation
|   4. Mitra/Bakul proses pesanan
|   5. Setelah selesai → kewajiban setoran terbentuk di settlements
*/

return new class extends Migration
{
    public function up(): void
    {
        // ----------------------------------------------------------------
        // Pembayaran order (satu per order)
        // ----------------------------------------------------------------
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('method', ['bank_transfer', 'qris', 'ewallet'])->nullable();
            $table->string('payment_to')->nullable();     // nama bank/ewallet tujuan
            $table->string('account_number', 40)->nullable(); // nomor rekening/VA
            $table->decimal('amount', 14, 2);
            $table->enum('status', ['pending', 'confirmed', 'rejected', 'expired'])->default('pending');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        // ----------------------------------------------------------------
        // Konfirmasi pembayaran dari Pembeli (bukti transfer)
        // Anti-duplikat: satu order hanya bisa submit sekali selama pending
        // ----------------------------------------------------------------
        Schema::create('payment_confirmations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete(); // Bakul yang verifikasi
            $table->enum('payment_method', ['bank_transfer', 'qris', 'ewallet']);
            $table->string('payment_destination')->nullable(); // bank/ewallet yg dipilih Pembeli
            $table->string('account_number', 40)->nullable();  // nomor rekening/VA tujuan
            $table->decimal('amount', 14, 2);
            $table->string('sender_name')->nullable();
            $table->string('sender_bank', 50)->nullable();
            $table->string('proof_file')->nullable();           // path file bukti
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });

        // ----------------------------------------------------------------
        // Kewajiban setoran Bakul ke Mitra
        // ----------------------------------------------------------------
        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partnership_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bakul_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('umkm_profile_id')->constrained('umkm_profiles')->restrictOnDelete();
            $table->string('settlement_number', 30)->unique();
            $table->decimal('total_sales', 14, 2)->default(0);  // total omzet penjualan
            $table->decimal('total_commission', 14, 2)->default(0); // keuntungan Bakul
            $table->decimal('amount_due', 14, 2)->default(0);   // yang harus disetor ke Mitra
            $table->decimal('amount_paid', 14, 2)->default(0);  // yang sudah disetor
            $table->decimal('platform_fee_total', 14, 2)->default(0); // total biaya platform
            $table->enum('status', ['open', 'partial', 'paid', 'overdue'])->default('open');
            $table->date('due_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['bakul_user_id', 'status']);
            $table->index(['umkm_profile_id', 'status']);
        });

        // ----------------------------------------------------------------
        // Detail item dalam satu tagihan setoran
        // ----------------------------------------------------------------
        Schema::create('settlement_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('settlement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->decimal('sell_price', 14, 2);
            $table->decimal('base_price', 14, 2);
            $table->decimal('commission', 14, 2);    // keuntungan Bakul per item
            $table->decimal('platform_fee', 14, 2)->default(0);
            $table->decimal('amount_to_mitra', 14, 2); // yang harus disetor Bakul ke Mitra
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });

        // ----------------------------------------------------------------
        // Pembayaran / bukti setor Bakul ke Mitra
        // ----------------------------------------------------------------
        Schema::create('settlement_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('settlement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paid_by')->constrained('users')->restrictOnDelete(); // Bakul
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 50)->nullable();
            $table->string('proof_file')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // ----------------------------------------------------------------
        // Aturan biaya platform (Rp 500 – Rp 5.000 sliding scale)
        // ----------------------------------------------------------------
        Schema::create('platform_fee_rules', function (Blueprint $table) {
            $table->id();
            $table->decimal('min_transaction', 14, 2)->default(0);
            $table->decimal('max_transaction', 14, 2)->nullable();  // NULL = tak terbatas
            $table->decimal('fee_amount', 14, 2);    // nominal biaya flat untuk range ini
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // ----------------------------------------------------------------
        // Rekaman biaya platform per transaksi
        // ----------------------------------------------------------------
        Schema::create('platform_fee_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rule_id')->nullable()->constrained('platform_fee_rules')->nullOnDelete();
            $table->decimal('transaction_amount', 14, 2);
            $table->decimal('fee_amount', 14, 2);    // snapshot biaya saat transaksi
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_fee_transactions');
        Schema::dropIfExists('platform_fee_rules');
        Schema::dropIfExists('settlement_payments');
        Schema::dropIfExists('settlement_details');
        Schema::dropIfExists('settlements');
        Schema::dropIfExists('payment_confirmations');
        Schema::dropIfExists('payments');
    }
};
