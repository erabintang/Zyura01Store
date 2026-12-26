<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Rincian setoran dapat berasal dari pesanan website atau penjualan luar website.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settlement_details', function (Blueprint $table) {
            $table->unsignedBigInteger('offline_sale_id')->nullable()->after('order_item_id');
            $table->index('offline_sale_id');
        });
    }

    public function down(): void
    {
        Schema::table('settlement_details', function (Blueprint $table) {
            $table->dropIndex(['offline_sale_id']);
            $table->dropColumn('offline_sale_id');
        });
    }
};
