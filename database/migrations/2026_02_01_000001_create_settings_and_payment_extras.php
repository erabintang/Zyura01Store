<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Pengaturan aplikasi + perluasan konfirmasi pembayaran
|--------------------------------------------------------------------------
| settings        : penyimpanan key-value (form builder, QRIS, nomor e-wallet)
| umkm_profiles   : qris_payload + qris_image untuk QRIS dinamis
| payment_confirmations : kolom e-wallet / VA / payload QRIS yang dipilih
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->string('type', 20)->default('string');
            $table->string('group', 40)->default('umum');
            $table->timestamps();
        });

        Schema::table('umkm_profiles', function (Blueprint $table) {
            $table->text('qris_payload')->nullable()->after('banner');
            $table->string('qris_image')->nullable()->after('qris_payload');
        });

        Schema::table('bakul_profiles', function (Blueprint $table) {
            $table->string('qris_image')->nullable()->after('logo');
            $table->text('qris_payload')->nullable()->after('qris_image');
        });

        Schema::table('payment_confirmations', function (Blueprint $table) {
            $table->string('ewallet', 20)->nullable()->after('payment_destination');
            $table->string('va_number', 40)->nullable()->after('account_number');
            $table->text('qris_payload')->nullable()->after('va_number');
            $table->string('buyer_email')->nullable()->after('sender_bank');
            $table->timestamp('submitted_at')->nullable()->after('status');
            $table->index(['status', 'created_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('delivered_at')->nullable()->after('shipped_at');
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('delivered_at');
        });

        Schema::table('payment_confirmations', function (Blueprint $table) {
            $table->dropColumn(['ewallet', 'va_number', 'qris_payload', 'buyer_email', 'submitted_at']);
        });

        Schema::table('bakul_profiles', function (Blueprint $table) {
            $table->dropColumn(['qris_image', 'qris_payload']);
        });

        Schema::table('umkm_profiles', function (Blueprint $table) {
            $table->dropColumn(['qris_payload', 'qris_image']);
        });

        Schema::dropIfExists('settings');
    }
};
