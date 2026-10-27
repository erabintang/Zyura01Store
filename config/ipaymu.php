<?php

/*
|--------------------------------------------------------------------------
| iPaymu Payment Gateway (API v2)
|--------------------------------------------------------------------------
| Kredensial diambil dari menu Integration pada dashboard iPaymu
| (Sandbox dan Production terpisah). Selama IPAYMU_VA dan IPAYMU_API_KEY
| belum diisi, integrasi dianggap nonaktif dan seluruh alur checkout
| tetap berjalan seperti sebelumnya (virtual account simulasi).
|
| Signature v2 memakai API Key sebagai kunci HMAC, sedangkan validasi
| callback dari iPaymu memakai nomor VA sebagai secret key.
*/

return [

    'base_url' => env('IPAYMU_BASE_URL', 'https://sandbox.ipaymu.com/api/v2'),

    'va' => env('IPAYMU_VA'),

    'api_key' => env('IPAYMU_API_KEY'),

    /*
    | True bila base_url menunjuk ke lingkungan sandbox. Dipakai antarmuka
    | untuk menampilkan panduan pengujian (QRIS sandbox tidak bisa dibayar
    | sungguhan, pembayaran disimulasikan lewat simulator iPaymu).
    */
    'is_sandbox' => str_contains(strtolower((string) env('IPAYMU_BASE_URL', 'https://sandbox.ipaymu.com/api/v2')), 'sandbox'),

    // Masa berlaku sesi pembayaran yang dikirim ke iPaymu.
    'expired' => (int) env('IPAYMU_EXPIRED', 24),

    'expired_type' => env('IPAYMU_EXPIRED_TYPE', 'hours'),

    // Timeout HTTP (detik) untuk panggilan API iPaymu.
    'timeout' => (int) env('IPAYMU_TIMEOUT', 20),

];
