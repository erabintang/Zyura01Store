<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom sesi pembayaran iPaymu pada pesanan.
 * Bersifat non-destruktif: kolom nullable, data lama tidak tersentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('ipaymu_session_id', 64)->nullable()->after('va_number');
            $table->unsignedBigInteger('ipaymu_transaction_id')->nullable()->after('ipaymu_session_id');
            $table->text('ipaymu_payment_url')->nullable()->after('ipaymu_transaction_id');

            $table->index('ipaymu_session_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['ipaymu_session_id']);
            $table->dropColumn(['ipaymu_session_id', 'ipaymu_transaction_id', 'ipaymu_payment_url']);
        });
    }
};
