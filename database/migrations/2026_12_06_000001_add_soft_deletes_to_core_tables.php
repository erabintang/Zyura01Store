<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Soft Delete untuk tabel inti ZYURA01 Store
|--------------------------------------------------------------------------
| Aditif saja: hanya MENAMBAH kolom `deleted_at` (nullable) + index.
| Tidak ada DROP/TRUNCATE/UPDATE data. Data lama tetap utuh.
|
| PERINGATAN: 127.0.0.1:8001 dan https://zyura01store.web.id memakai
| database yang sama. Jangan pernah menjalankan migrate:fresh / db:wipe.
*/

return new class extends Migration
{
    private const TABLES = ['users', 'orders', 'order_items', 'payment_confirmations'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'deleted_at')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->softDeletes();          // deleted_at TIMESTAMP NULL
                $blueprint->index('deleted_at');    // mempercepat filter WHERE deleted_at IS NULL
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'deleted_at')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropSoftDeletes();
            });
        }
    }
};
