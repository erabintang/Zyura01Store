<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom sesi pembayaran Midtrans pada pesanan.
 * Bersifat non-destruktif: semua kolom nullable dan data lama tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('midtrans_order_id', 64)->nullable()->after('ipaymu_payment_url');
            $table->string('midtrans_token', 128)->nullable()->after('midtrans_order_id');
            $table->text('midtrans_redirect_url')->nullable()->after('midtrans_token');

            $table->index('midtrans_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['midtrans_order_id']);
            $table->dropColumn(['midtrans_order_id', 'midtrans_token', 'midtrans_redirect_url']);
        });
    }
};
