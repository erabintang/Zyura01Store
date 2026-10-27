<?php

/*
|--------------------------------------------------------------------------
| Midtrans (Snap) — Gateway pembayaran pengganti yang bisa diuji
|--------------------------------------------------------------------------
| Berbeda dengan sandbox iPaymu yang hanya menampilkan contoh QRIS/VA,
| sandbox Midtrans BENAR-BENAR dapat diselesaikan (GoPay Simulator,
| VA simulator, QRIS simulator, kartu uji), sehingga cocok untuk demo.
|
| Kredensial diambil dari dashboard Midtrans:
|   Settings > Access Keys (Sandbox / Production terpisah).
|
| Selama MIDTRANS_SERVER_KEY kosong, integrasi dianggap nonaktif.
*/

return [

    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),

    'merchant_id' => env('MIDTRANS_MERCHANT_ID'),

    // Client key hanya dipakai bila nanti memasang Snap.js di browser.
    'client_key' => env('MIDTRANS_CLIENT_KEY'),

    'server_key' => env('MIDTRANS_SERVER_KEY'),

    // Override manual bila perlu (mis. proxy internal).
    'snap_url' => env('MIDTRANS_SNAP_URL'),

    'api_url' => env('MIDTRANS_API_URL'),

    'timeout' => (int) env('MIDTRANS_TIMEOUT', 20),

];
