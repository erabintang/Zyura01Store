<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambah kolom di orders untuk track pembayaran fee terpisah
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('is_pickup_at_store')->default(false)->after('courier');
            $table->boolean('platform_fee_paid')->default(false)->after('platform_fee');
            $table->timestamp('platform_fee_paid_at')->nullable()->after('platform_fee_paid');
        });

        // Tambah kolom di payment_confirmations untuk 2 bukti terpisah
        Schema::table('payment_confirmations', function (Blueprint $table) {
            $table->string('product_proof_file')->nullable()->after('proof_file_2');
            $table->string('fee_proof_file')->nullable()->after('product_proof_file');
            $table->boolean('is_pickup_payment')->default(false)->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['is_pickup_at_store', 'platform_fee_paid', 'platform_fee_paid_at']);
        });

        Schema::table('payment_confirmations', function (Blueprint $table) {
            $table->dropColumn(['product_proof_file', 'fee_proof_file', 'is_pickup_payment']);
        });
    }
};
