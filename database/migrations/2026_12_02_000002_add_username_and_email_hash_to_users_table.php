<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Username + hash email
|--------------------------------------------------------------------------
| - `username` dipakai untuk login admin (admin@123) dan akun lain yang
|   tidak memakai alamat email sebagai nama masuk.
| - `email` disimpan terenkripsi (AES-256 lewat APP_KEY) dan `email_hash`
|   menyimpan sidik SHA-256 (HMAC) untuk pencarian & cek duplikat, sehingga
|   alamat email tidak pernah dibandingkan sebagai teks biasa.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 60)->nullable()->after('name');
            $table->string('email_hash', 64)->nullable()->after('email');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['email']);
            $table->text('email')->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unique('username');
            $table->unique('email_hash');
        });

        // Enkripsi email lama + hitung hash-nya.
        DB::table('users')
            ->select('id', 'email')
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $plain = (string) $row->email;

                    try {
                        $plain = Crypt::decryptString($plain);
                    } catch (\Throwable) {
                        // Masih teks biasa (data lama) — akan dienkripsi di bawah.
                    }

                    DB::table('users')->where('id', $row->id)->update([
                        'email'      => Crypt::encryptString($plain),
                        'email_hash' => User::hashEmail($plain),
                    ]);
                }
            });

        // Akun Admin Web bawaan: login `admin` / password `admin123`.
        $admin = DB::table('users')->where('role', User::ROLE_SUPER_ADMIN)->orderBy('id')->first();

        if ($admin && empty($admin->username)) {
            DB::table('users')->where('id', $admin->id)->update([
                'username'          => 'admin',
                'password'          => Hash::make('admin123'),
                'status'            => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
            $table->dropUnique(['email_hash']);
            $table->dropColumn(['username', 'email_hash']);
        });
    }
};
