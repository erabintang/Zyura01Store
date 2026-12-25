<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Tabel Pesanan ZYURA01 Store
|--------------------------------------------------------------------------
| carts, cart_items, orders, order_items, order_status_histories,
| reviews, wishlists
*/

return new class extends Migration
{
    public function up(): void
    {
        // ----------------------------------------------------------------
        // Keranjang belanja (sementara)
        // ----------------------------------------------------------------
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reseller_product_id')->nullable()->constrained('reseller_products')->nullOnDelete();
            $table->foreignId('price_option_id')->nullable()->constrained('price_options')->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('price_at_add', 14, 2);    // snapshot harga saat ditambah ke keranjang
            $table->timestamps();

            $table->unique(['cart_id', 'product_id', 'reseller_product_id']);
        });

        // ----------------------------------------------------------------
        // Pesanan
        // ----------------------------------------------------------------
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 30)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();         // Pembeli
            $table->foreignId('bakul_user_id')->constrained('users')->restrictOnDelete(); // Bakul penjual
            $table->foreignId('umkm_profile_id')->constrained('umkm_profiles')->restrictOnDelete();
            $table->foreignId('address_id')->nullable()->constrained('addresses')->nullOnDelete();
            $table->json('shipping_address');   // snapshot alamat saat checkout
            $table->enum('status', [
                'pending_payment',
                'waiting_confirmation',
                'processing',
                'shipped',
                'completed',
                'cancelled',
            ])->default('pending_payment');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('shipping_cost', 14, 2)->default(0);
            $table->decimal('platform_fee', 14, 2)->default(0);  // biaya layanan snapshot
            $table->decimal('total', 14, 2)->default(0);
            $table->string('courier', 50)->nullable();
            $table->string('courier_service', 50)->nullable();
            $table->string('tracking_number', 60)->nullable();
            $table->text('notes')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('processing_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['bakul_user_id', 'status']);
            $table->index(['umkm_profile_id', 'status']);
            $table->index(['order_number']);
        });

        // ----------------------------------------------------------------
        // Item dalam pesanan (snapshot harga saat checkout)
        // ----------------------------------------------------------------
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reseller_product_id')->nullable()->constrained('reseller_products')->nullOnDelete();
            $table->foreignId('price_option_id')->nullable()->constrained('price_options')->nullOnDelete();
            $table->string('product_name');         // snapshot nama
            $table->string('product_image')->nullable(); // snapshot gambar
            $table->decimal('base_price_snapshot', 14, 2);    // harga dasar Mitra saat checkout
            $table->decimal('sell_price_snapshot', 14, 2);    // harga jual Bakul saat checkout
            $table->unsignedInteger('quantity');
            $table->decimal('subtotal', 14, 2);     // sell_price_snapshot * quantity
            $table->timestamps();
        });

        // ----------------------------------------------------------------
        // Riwayat perubahan status pesanan
        // ----------------------------------------------------------------
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30);
            $table->text('note')->nullable();
            $table->string('actor_type', 20)->default('system');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->timestamps();
        });

        // ----------------------------------------------------------------
        // Ulasan produk oleh Pembeli (satu ulasan per order_item)
        // ----------------------------------------------------------------
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('comment')->nullable();
            $table->string('image')->nullable();
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();

            $table->unique(['order_item_id', 'user_id']);
        });

        // ----------------------------------------------------------------
        // Wishlist Pembeli
        // ----------------------------------------------------------------
        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
