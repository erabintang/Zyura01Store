<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Membaca database MySQL aktif untuk panel "Basis Data".
 * Daftar tabel, kolom, dan isi tabel diakses lewat Schema builder / Eloquent
 * query builder (bukan SQL bebas), sehingga panel hanya bisa membaca data.
 */
class DatabaseBrowser
{
    public function driver(): string
    {
        return DB::connection()->getDriverName();
    }

    public function databaseName(): string
    {
        return (string) DB::connection()->getDatabaseName();
    }

    public function host(): string
    {
        return (string) config('database.connections.mysql.host');
    }

    /**
     * @return array<int, array{name: string, rows: int}>
     */
    public function tables(): array
    {
        $database = $this->databaseName();

        // getTables() mengembalikan semua skema di server MySQL — batasi ke
        // database yang sedang dipakai aplikasi.
        $names = collect(Schema::getTables())
            ->filter(fn (array $table): bool => ($table['schema'] ?? null) === $database)
            ->pluck('name')
            ->filter()
            ->sort()
            ->values();

        $tables = [];

        foreach ($names as $name) {
            $tables[] = [
                'name' => $name,
                'rows' => DB::table($name)->count(),
            ];
        }

        return $tables;
    }

    public function tableNames(): array
    {
        return array_column($this->tables(), 'name');
    }

    public function hasTable(string $table): bool
    {
        return $this->isValidTable($table) && Schema::hasTable($table);
    }

    /**
     * @return array<int, array{name: string, type: string, nullable: bool, default: mixed}>
     */
    public function columns(string $table): array
    {
        return array_map(fn ($column) => [
            'name'     => $column['name'],
            'type'     => $column['type_name'] ?? (string) ($column['type'] ?? ''),
            'nullable' => (bool) ($column['nullable'] ?? true),
            'default'  => $column['default'] ?? null,
        ], Schema::getColumns($table));
    }

    /**
     * Buang karakter yang tidak boleh ada di nama tabel pada URL.
     */
    public function isValidTable(string $table): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9_]+$/', $table);
    }

    /**
     * Dump SQL (struktur + data) untuk cadangan / pindah server MySQL.
     */
    public function dump(): string
    {
        $out = "-- ZYURA01 Store — cadangan database\n";
        $out .= '-- Driver   : '.$this->driver()."\n";
        $out .= '-- Database : '.$this->databaseName()."\n";
        $out .= '-- Dibuat   : '.now()->toDateTimeString()."\n\n";

        $out .= "SET FOREIGN_KEY_CHECKS = 0;\nSET NAMES utf8mb4;\n\n";

        foreach ($this->tables() as $table) {
            $name = $table['name'];

            $out .= '-- Tabel `'.$name.'` ('.$table['rows']." baris)\n";
            $out .= 'DROP TABLE IF EXISTS '.$this->wrap($name).";\n";
            $out .= rtrim((string) $this->createStatement($name), ';').";\n";
            $out .= $this->insertStatements($name)."\n";
        }

        $out .= "SET FOREIGN_KEY_CHECKS = 1;\n";

        return $out;
    }

    private function createStatement(string $table): string
    {
        $row = (array) DB::selectOne('SHOW CREATE TABLE '.$this->wrap($table));

        return (string) (array_values($row)[1] ?? '');
    }

    private function insertStatements(string $table): string
    {
        $pdo = DB::connection()->getPdo();
        $sql = '';

        foreach (DB::table($table)->cursor() as $row) {
            $row = (array) $row;

            $columns = implode(', ', array_map(fn ($column) => $this->wrap((string) $column), array_keys($row)));
            $values = implode(', ', array_map(function ($value) use ($pdo) {
                if ($value === null) {
                    return 'NULL';
                }

                if (is_int($value) || is_float($value)) {
                    return (string) $value;
                }

                if (is_bool($value)) {
                    return $value ? '1' : '0';
                }

                return $pdo->quote((string) $value);
            }, array_values($row)));

            $sql .= 'INSERT INTO '.$this->wrap($table).' ('.$columns.') VALUES ('.$values.");\n";
        }

        return $sql;
    }

    private function wrap(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
}
