<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

/**
 * Akun Admin Web bawaan memakai email zyura01store@gmail.com / password admin123.
 * Migration ini menyelaraskan akun admin yang sudah ada tanpa menyentuh data lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        $admin = User::query()
            ->where('role', User::ROLE_SUPER_ADMIN)
            ->orderBy('id')
            ->first();

        if (! $admin) {
            return;
        }

        if (! User::emailExists('zyura01store@gmail.com', $admin->id)) {
            $admin->email = 'zyura01store@gmail.com';
        }

        $admin->password          = 'admin123';
        $admin->status            = User::STATUS_ACTIVE;
        $admin->email_verified_at = $admin->email_verified_at ?? now();
        $admin->save();
    }

    public function down(): void
    {
        // Kredensial admin tidak dikembalikan otomatis.
    }
};
