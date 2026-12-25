<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Menyiapkan akun Admin Web tanpa menghapus data lain.
 *
 * Login: zyura01store@gmail.com / admin123
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()
            ->where('role', User::ROLE_SUPER_ADMIN)
            ->orderBy('id')
            ->first() ?? new User();

        $admin->name              = $admin->name ?: 'Super Admin ZYURA01';
        $admin->email             = 'zyura01store@gmail.com';
        $admin->password          = 'admin123';
        $admin->role              = User::ROLE_SUPER_ADMIN;
        $admin->status            = User::STATUS_ACTIVE;
        $admin->email_verified_at = $admin->email_verified_at ?? now();

        if (! $admin->username) {
            $admin->username = 'admin';
        }

        $admin->save();

        $this->command?->info('Admin Web: zyura01store@gmail.com / admin123');
    }
}
