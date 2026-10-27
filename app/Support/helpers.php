<?php

use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi rupiah tanpa desimal: 200000 -> "Rp200.000".
     */
    function rupiah(float|int|string|null $value): string
    {
        return 'Rp'.number_format((float) $value, 0, ',', '.');
    }
}

if (! function_exists('rupiah_short')) {
    /**
     * Format ringkas untuk statistik: 1.452.000 -> "1,4 jt".
     */
    function rupiah_short(float|int|string|null $value): string
    {
        $value = (float) $value;

        return match (true) {
            $value >= 1_000_000_000 => number_format($value / 1_000_000_000, 1, ',', '.').' M',
            $value >= 1_000_000 => number_format($value / 1_000_000, 1, ',', '.').' jt',
            $value >= 1_000 => number_format($value / 1_000, 1, ',', '.').' rb',
            default => (string) $value,
        };
    }
}

if (! function_exists('tanggal_id')) {
    /**
     * Tanggal berbahasa Indonesia: "21 Oktober 2026".
     */
    function tanggal_id(?Carbon $date, bool $withTime = false): string
    {
        if (! $date) {
            return '-';
        }

        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        $label = $date->day.' '.$months[$date->month].' '.$date->year;

        return $withTime ? $label.', '.$date->format('H:i').' WIB' : $label;
    }
}
