<?php

namespace App\Services;

/**
 * Server MariaDB milik proyek ZYURA01 Store.
 *
 * Mesin (storage/mysql/engine) dan data (storage/mysql/data) disimpan di dalam
 * proyek, jadi database menyala sendiri ketika proyek dijalankan tanpa membuka
 * XAMPP, Laragon, atau panel lain.
 */
class DatabaseRunner
{
    /** Perintah artisan yang tidak butuh database (build time). */
    private const SKIP_COMMANDS = ['config:cache', 'config:clear', 'package:discover', 'vendor:publish'];

    /** @var resource|null Proses mysqld yang baru dinyalakan proses ini. */
    private static $server = null;

    /** Pastikan database hidup. Mengembalikan true bila port MySQL siap. */
    public static function ensure(): bool
    {
        if (! static::shouldManage()) {
            return true;
        }

        if (static::isUp()) {
            return true;
        }

        $binary = static::binary();

        if ($binary === '') {
            return false;
        }

        $lock = static::lock();

        if ($lock === null) {
            return static::isUp();
        }

        try {
            // Proses lain mungkin baru saja menyalakannya.
            if (static::isUp()) {
                return true;
            }

            static::writeConfigFile();

            if (! static::dataDirectoryIsReady()) {
                static::installDataDirectory($binary);
            }

            static::spawn($binary);

            if (static::waitUntilUp(40)) {
                static::createDatabase();

                return true;
            }

            return false;
        } catch (\Throwable) {
            return false;
        } finally {
            if (is_resource($lock)) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }

    /** Cek cepat: port MySQL terbuka? */
    public static function isUp(): bool
    {
        $connection = static::connection();

        $socket = @fsockopen($connection[0], $connection[1], $errno, $error, 0.5);

        if (is_resource($socket)) {
            fclose($socket);

            return true;
        }

        return false;
    }

    public static function shouldManage(): bool
    {
        if (! (bool) config('zyura.database.autostart', true)) {
            return false;
        }

        if (config('database.default') !== 'mysql') {
            return false;
        }

        if (! app()->environment('local')) {
            return false;
        }

        if (app()->runningInConsole() && in_array($_SERVER['argv'][1] ?? '', self::SKIP_COMMANDS, true)) {
            return false;
        }

        return static::binary() !== '';
    }

    /** @return array{0:string,1:int} */
    private static function connection(): array
    {
        $host = (string) config('database.connections.mysql.host', '127.0.0.1');
        $port = (int) config('database.connections.mysql.port', 3306);

        return [$host, $port];
    }

    private static function basedir(): string
    {
        $candidates = [
            (string) config('zyura.database.basedir', ''),
            storage_path('mysql/engine'),
            'C:/xampp/mysql',
            'C:/laragon/bin/mysql/mysql-8.0.30-winx64',
            'C:/laragon/bin/mysql/mysql-5.7.39-winx64',
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === '') {
                continue;
            }

            $path = static::normalize($candidate);

            if (is_dir($path.'/bin')) {
                return $path;
            }
        }

        return '';
    }

    private static function binary(): string
    {
        $basedir = static::basedir();

        if ($basedir === '') {
            return '';
        }

        $name = PHP_OS_FAMILY === 'Windows' ? 'mysqld.exe' : 'mysqld';
        $binary = $basedir.'/bin/'.$name;

        return is_file($binary) ? $binary : '';
    }

    private static function datadir(): string
    {
        $configured = (string) config('zyura.database.datadir', '');
        $path = $configured !== '' ? $configured : storage_path('mysql/data');

        return static::normalize($path);
    }

    private static function normalize(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }

    private static function dataDirectoryIsReady(): bool
    {
        return is_file(static::datadir().'/ibdata1');
    }

    /** Data dir belum ada (salinan baru proyek) sehingga perlu inisialisasi. */
    private static function installDataDirectory(string $binary): void
    {
        $datadir = static::datadir();
        @mkdir($datadir, 0777, true);

        $installerName = PHP_OS_FAMILY === 'Windows' ? 'mysql_install_db.exe' : 'mysql_install_db';
        $installer = dirname($binary).'/'.$installerName;
        $basedir = static::basedir();

        if (is_file($installer)) {
            $command = escapeshellarg($installer)
                .' --basedir='.escapeshellarg($basedir)
                .' --datadir='.escapeshellarg($datadir);
        } else {
            $command = escapeshellarg($binary)
                .' --initialize-insecure --basedir='.escapeshellarg($basedir)
                .' --datadir='.escapeshellarg($datadir);
        }

        @exec($command.' 2>&1', $output, $status);
    }

    /** Tulis my.ini sesuai port dan folder proyek saat ini. */
    private static function writeConfigFile(): void
    {
        $path = storage_path('mysql/my.ini');
        @mkdir(dirname($path), 0777, true);

        $connection = static::connection();
        $port = $connection[1];

        $lines = [
            '[mysqld]',
            'basedir='.static::basedir(),
            'datadir='.static::datadir(),
            'port='.$port,
            'bind-address=127.0.0.1',
            'character-set-server=utf8mb4',
            'collation-server=utf8mb4_unicode_ci',
            'skip-name-resolve',
            'innodb_buffer_pool_size=64M',
            'log-error='.static::normalize(storage_path('mysql/error.log')),
            '',
            '[client]',
            'port='.$port,
            '',
        ];

        @file_put_contents($path, implode(PHP_EOL, $lines));
    }

    private static function spawn(string $binary): void
    {
        $log = storage_path('mysql/console.log');
        @mkdir(dirname($log), 0777, true);

        $ini = storage_path('mysql/my.ini');

        if (PHP_OS_FAMILY !== 'Windows') {
            @exec(escapeshellarg($binary).' --defaults-file='.escapeshellarg($ini).' >> '.escapeshellarg($log).' 2>&1 &');

            return;
        }

        // Nyalakan MariaDB sebagai proses terpisah (jendela tersembunyi) agar
        // tetap hidup ketika jendela terminal aplikasi ditutup. Dimatikan dengan
        // aman lewat matikan-aplikasi.bat (mysqladmin shutdown) atau
        // `mysqladmin --protocol=tcp -h 127.0.0.1 -P <port> -u root shutdown`.
        $exe = static::normalize($binary);
        $iniFile = static::normalize($ini);
        $errorLog = static::normalize(storage_path('mysql/console-error.log'));

        // PowerShell dipakai hanya untuk melepas proses MariaDB dari terminal
        // aplikasi. Keluaran PowerShell dialihkan ke berkas (bukan pipa) supaya
        // perintah artisan tidak menunggu MariaDB berhenti.
        $script = "Start-Process -FilePath '{$exe}' -ArgumentList '--defaults-file={$iniFile}' -WindowStyle Hidden";
        $descriptors = [
            0 => ['file', 'NUL', 'r'],
            1 => ['file', $log, 'a'],
            2 => ['file', $errorLog, 'a'],
        ];

        $process = @proc_open(['powershell.exe', '-NoProfile', '-ExecutionPolicy', 'Bypass', '-Command', $script], $descriptors, $pipes);

        if (is_resource($process)) {
            @proc_close($process);
        }
    }

    private static function waitUntilUp(int $seconds): bool
    {
        $deadline = microtime(true) + $seconds;

        while (microtime(true) < $deadline) {
            usleep(300_000);

            if (static::isUp()) {
                return true;
            }
        }

        return false;
    }

    /** Database aplikasi belum ada (data dir baru) sehingga dibuat. */
    private static function createDatabase(): void
    {
        $config = config('database.connections.mysql');
        $database = (string) ($config['database'] ?? '');

        if ($database === '') {
            return;
        }

        try {
            $dsn = 'mysql:host='.$config['host'].';port='.($config['port'] ?? 3306);

            $pdo = new \PDO($dsn, $config['username'], $config['password'], [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_TIMEOUT => 5,
            ]);

            $safe = str_replace('`', '', $database);

            $pdo->exec('CREATE DATABASE IF NOT EXISTS `'.$safe.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (\Throwable) {
            // Perintah pemanggil yang akan melaporkan bila tetap gagal.
        }
    }

    /** @return resource|null */
    private static function lock()
    {
        $path = storage_path('mysql/autostart.lock');
        @mkdir(dirname($path), 0777, true);

        $handle = @fopen($path, 'c');

        if ($handle === false) {
            return null;
        }

        if (! @flock($handle, LOCK_EX)) {
            fclose($handle);

            return null;
        }

        return $handle;
    }
}
