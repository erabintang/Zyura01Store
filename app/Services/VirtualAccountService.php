<?php

namespace App\Services;

/**
 * Nomor Virtual Account e-wallet.
 *
 * Nomor HP toko/bakul diubah menjadi VA yang bisa ditransfer lewat m-banking
 * atau ATM tanpa pembeli perlu memasang aplikasi e-wallet tujuan.
 * Format: 8808 + kode wallet + 8 digit terakhir nomor HP  (16 digit).
 */
class VirtualAccountService
{
    private const PREFIX = '8808';

    private const CODES = [
        'OVO'       => '01',
        'DANA'      => '02',
        'GoPay'     => '03',
        'ShopeePay' => '04',
    ];

    public function forWallet(string $wallet, string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $digits = ltrim($digits, '0');
        $digits = str_pad(substr($digits, -8), 8, '0', STR_PAD_LEFT);

        $code = self::CODES[$wallet] ?? '09';

        return self::PREFIX . $code . $digits;
    }

    public function label(string $wallet): string
    {
        return config("zyura.ewallets.{$wallet}.label", $wallet);
    }
}
