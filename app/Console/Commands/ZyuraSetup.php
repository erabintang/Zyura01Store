<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyiapkan aplikasi sekali jalan: buat database MySQL bila belum ada
 * (mis. setelah dibuat lewat phpMyAdmin), jalankan migrasi, isi data awal
 * bila masih kosong, dan tautkan storage.
 */
class ZyuraSetup extends Command
{
    protected $signature = 'zyura:setup
                            {--fresh : Hapus semua tabel lalu migrasi ulang (data hilang)}
                            {--seed : Paksa isi ulang data contoh}';

    protected $description = 'Siapkan database MySQL, migrasi, dan data awal ZYURA01 Store secara otomatis';

    public function handle(): int
    {
        $this->ensureEnv();
        $this->ensureRunner();
        $this->ensureDatabase();

        $this->info('→ Menjalankan migrasi…');

        $migrate = $this->call('migrate', array_filter([
            '--force' => true,
        ]) + ($this->option('fresh') ? ['--fresh' => true] : []));

        if ($migrate !== self::SUCCESS) {
            $this->newLine();
            $this->error('Migrasi gagal. Pastikan server MySQL sedang berjalan dan DB_* di .env benar.');

            return self::FAILURE;
        }

        $needsSeed = $this->option('seed') || $this->databaseIsEmpty();

        if ($needsSeed) {
            $this->info('→ Mengisi data awal (seeder)…');
            $this->call('db:seed', ['--force' => true]);
        } else {
            $this->line('→ Data sudah ada, seeder dilewati.');
        }

        $this->ensureStorageLink();

        $this->newLine();
        $this->info('ZYURA01 Store siap dijalankan.');
        $this->line('  Basis data : '.$this->databaseLabel().'  →  /admin/basis-data');
        $this->line('  Admin Web : zyura01store@gmail.com / admin123  →  /admin/masuk');
        $this->line('  Mitra     : mitra@zyura01.test / password');
        $this->line('  Bakul     : bakul@zyura01.test / password');
        $this->line('  Pembeli   : pembeli@zyura01.test / password');

        return self::SUCCESS;
    }

    /**
     * Tautkan public/storage bila filesystem mendukung symlink.
     * Pada drive non-NTFS (FAT32/exFAT) tautan tidak bisa dibuat; berkas tetap
     * dilayani oleh rute /storage/{path} sehingga aplikasi berjalan normal.
     */
    private function ensureStorageLink(): void
    {
        if (file_exists(public_path('storage'))) {
            return;
        }

        try {
            if (@symlink(storage_path('app/public'), public_path('storage'))) {
                $this->line('→ public/storage ditautkan ke storage/app/public.');
            }
        } catch (\Throwable) {
            // Diamkan: rute /storage/{path} menjadi fallback penyajian berkas.
        }
    }

    /** Nyalakan MariaDB milik proyek bila belum berjalan. */
    private function ensureRunner(): void
    {
        if (! \App\Services\DatabaseRunner::ensure()) {
            $this->warn('Database proyek belum bisa dinyalakan otomatis; periksa storage/mysql/error.log.');
        }
    }

    private function ensureEnv(): void
    {
        if (! file_exists(base_path('.env'))) {
            copy(base_path('.env.example'), base_path('.env'));
            $this->call('key:generate', ['--force' => true]);
            $this->warn('File .env dibuat dari .env.example. Sesuaikan kredensial database bila perlu.');
        }
    }

    /**
     * Buat database MySQL bila belum ada, memakai kredensial DB_* di .env.
     * Berguna saat database belum dibuat lewat phpMyAdmin.
     */
    private function ensureDatabase(): void
    {
        if (config('database.default') !== 'mysql') {
            $this->warn('Proyek ini memakai MySQL. Set DB_CONNECTION=mysql di .env.');

            return;
        }

        $config = config('database.connections.mysql');
        $database = $config['database'] ?? null;

        if (! $database) {
            return;
        }

        try {
            DB::connection('mysql')->getPdo();
            $this->line("→ Database `{$database}` sudah ada.");

            return;
        } catch (\Throwable) {
            // Database belum ada (atau belum bisa diakses) → coba dibuat.
        }

        try {
            $dsn = sprintf('mysql:host=%s;port=%s', $config['host'], $config['port'] ?? 3306);
            $pdo = new \PDO($dsn, $config['username'], $config['password'], [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            ]);

            $pdo->exec(sprintf(
                'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
                str_replace('`', '', $database)
            ));

            $this->info("→ Database `{$database}` dibuat otomatis.");
        } catch (\Throwable $e) {
            $this->warn("Tidak bisa membuat database otomatis: {$e->getMessage()}");
            $this->line('  Buat database lewat phpMyAdmin, lalu jalankan ulang perintah ini.');
        }
    }

    private function databaseLabel(): string
    {
        $connection = (string) config('database.default');

        return $connection.' '.config("database.connections.{$connection}.database");
    }

    private function databaseIsEmpty(): bool
    {
        try {
            return ! Schema::hasTable('users') || User::query()->count() === 0;
        } catch (\Throwable) {
            return true;
        }
    }
}
