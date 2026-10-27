<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->string('phone', 20)->nullable()->after('email');
            $table->enum('gender', ['male', 'female'])->nullable()->after('phone');
            $table->date('birth_date')->nullable()->after('gender');
            $table->string('avatar')->nullable()->after('birth_date');
            $table->enum('role', ['customer', 'seller', 'admin'])->default('customer')->after('avatar');
            $table->string('google_id')->nullable()->unique()->after('role');
            $table->timestamp('last_login_at')->nullable()->after('google_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'gender', 'birth_date', 'avatar', 'role', 'google_id', 'last_login_at']);
            $table->string('password')->nullable(false)->change();
        });
    }
};
