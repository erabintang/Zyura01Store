<?php

use App\Services\SettingService;

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi Rupiah. Contoh: 25000 → "Rp 25.000"
     */
    function rupiah(float|int|string $amount, bool $withSymbol = true): string
    {
        $formatted = number_format((float) $amount, 0, ',', '.');

        return $withSymbol ? "Rp {$formatted}" : $formatted;
    }
}

if (! function_exists('rupiah_short')) {
    function rupiah_short(float|int|string $amount): string
    {
        $v = (float) $amount;

        if ($v >= 1_000_000) {
            return 'Rp ' . number_format($v / 1_000_000, 1, ',', '.') . ' jt';
        }
        if ($v >= 1_000) {
            return 'Rp ' . number_format($v / 1_000, 0, ',', '.') . ' rb';
        }

        return rupiah($v);
    }
}

if (! function_exists('tanggal_id')) {
    /**
     * Tanggal Indonesia. Contoh: "30 November 2026"
     */
    function tanggal_id(DateTimeInterface|string|null $date, bool $withTime = false): string
    {
        if (! $date) {
            return '-';
        }

        $dt = $date instanceof DateTimeInterface ? $date : Illuminate\Support\Carbon::parse($date);

        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $text = $dt->format('d') . ' ' . $bulan[(int) $dt->format('n')] . ' ' . $dt->format('Y');

        return $withTime ? $text . ', ' . $dt->format('H:i') . ' WIB' : $text;
    }
}

if (! function_exists('tanggal_waktu_id')) {
    function tanggal_waktu_id(DateTimeInterface|string|null $date): string
    {
        return tanggal_id($date, true);
    }
}

if (! function_exists('active_route')) {
    /**
     * Kembalikan 'active' bila route saat ini cocok.
     */
    function active_route(string|array $patterns, string $class = 'active'): string
    {
        foreach ((array) $patterns as $pattern) {
            if (request()->routeIs($pattern)) {
                return $class;
            }
        }

        return '';
    }
}

if (! function_exists('user_role_dashboard')) {
    function user_role_dashboard(): string
    {
        $user = auth()->user();

        if (! $user) {
            return route('home');
        }

        return match ($user->role) {
            'super_admin' => route('admin.dashboard'),
            'mitra'       => route('mitra.dashboard'),
            // Bakul yang memilih mode Pembeli tetap diarahkan ke panel Pembeli.
            'bakul'       => session('active_role') === 'bakul' ? route('bakul.dashboard') : route('buyer.dashboard'),
            default       => route('buyer.dashboard'),
        };
    }
}

if (! function_exists('relative_url')) {
    /**
     * Simpan tautan notifikasi sebagai path relatif agar tetap benar saat
     * dibuka dari alamat lokal maupun domain publik.
     */
    function relative_url(?string $url): ?string
    {
        if (! $url) {
            return $url;
        }

        $parts = parse_url($url);

        if (! $parts || empty($parts['host'])) {
            return $url;
        }

        return ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }
}

if (! function_exists('public_email_url')) {
    /**
     * Tautan di email selalu diarahkan ke alamat publik (domain), bukan
     * host lokal yang sedang dipakai saat email dipicu.
     */
    function public_email_url(?string $url): ?string
    {
        if (! $url) {
            return $url;
        }

        $base = rtrim((string) config('zyura.public_url', ''), '/');

        if ($base === '') {
            return $url;
        }

        $parts = parse_url($url);

        if (! $parts) {
            return $url;
        }

        return $base . ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }
}

if (! function_exists('mask_email')) {
    /**
     * Sembunyikan sebagian email: era***@gmail.com
     */
    function mask_email(?string $email): string
    {
        if (! $email || ! str_contains($email, '@')) {
            return '-';
        }

        [$name, $domain] = explode('@', $email, 2);

        return mb_substr($name, 0, 3) . '***@' . $domain;
    }
}

if (! function_exists('zyura_setting')) {
    function zyura_setting(string $key, mixed $default = null): mixed
    {
        return app(SettingService::class)->get($key, $default);
    }
}

if (! function_exists('html_clean')) {
    /**
     * Sanitasi HTML dari WYSIWYG: hanya tag aman yang diizinkan.
     * Mencegah XSS pada deskripsi produk / perjanjian yang dirender publik.
     */
    function html_clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $allowed = '<p><br><b><strong><i><em><u><s><ul><ol><li><h2><h3><h4><blockquote><a><hr><figure><figcaption><table><thead><tbody><tr><th><td><span><div>';

        $clean = strip_tags($html, $allowed);

        // Hapus semua atribut kecuali href pada <a> (dengan skema aman).
        $clean = preg_replace_callback('/<([a-z0-9]+)\s+([^>]*)>/i', function (array $m): string {
            $tag = strtolower($m[1]);

            if ($tag === 'a' && preg_match('/href\s*=\s*["\']([^"\']+)["\']/i', $m[2], $href)) {
                $url = trim($href[1]);

                if (preg_match('/^(https?:|mailto:|\/|#)/i', $url)) {
                    return '<a href="' . e($url) . '" rel="noopener noreferrer nofollow" target="_blank">';
                }
            }

            return '<' . $tag . '>';
        }, $clean);

        // Hapus event handler / javascript: yang lolos.
        $clean = preg_replace('/on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = preg_replace('/javascript\s*:/i', '', $clean);

        return trim($clean);
    }
}

if (! function_exists('wa_link')) {
    /**
     * Tautan WhatsApp dari nomor Indonesia (08xx / 62xx).
     */
    function wa_link(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '' || $digits === null) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return 'https://wa.me/' . $digits;
    }
}

if (! function_exists('initials')) {
    function initials(?string $name, int $length = 2): string
    {
        $name = trim((string) $name);

        if ($name === '') {
            return 'Z';
        }

        $words = preg_split('/\s+/', $name) ?: [];

        return strtoupper(mb_substr(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice($words, 0, $length))), 0, $length));
    }
}
