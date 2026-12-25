<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Tabel Notifikasi & Percakapan ZYURA01 Store
|--------------------------------------------------------------------------
*/

return new class extends Migration
{
    public function up(): void
    {
        // ----------------------------------------------------------------
        // Notifikasi in-app per user
        // ----------------------------------------------------------------
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 60);            // order_status|payment|partnership|profile|shipping
            $table->string('title');
            $table->text('body');
            $table->json('data')->nullable();      // extra data (order_id, etc.)
            $table->string('link')->nullable();    // URL untuk navigasi
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_read', 'created_at']);
        });

        // ----------------------------------------------------------------
        // Email logs (tracking pengiriman email)
        // ----------------------------------------------------------------
        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('to_email');
            $table->string('subject');
            $table->string('type', 60);            // order_placed|payment_confirmed|status_changed, etc.
            $table->json('data')->nullable();
            $table->enum('status', ['queued', 'sent', 'failed'])->default('queued');
            $table->text('error')->nullable();
            $table->timestamps();
        });

        // ----------------------------------------------------------------
        // Percakapan (Pembeli ↔ Bakul / Bakul ↔ Mitra)
        // ----------------------------------------------------------------
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('initiator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['initiator_id', 'last_message_at']);
            $table->index(['recipient_id', 'last_message_at']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->string('attachment')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('email_logs');
        Schema::dropIfExists('notifications');
    }
};
