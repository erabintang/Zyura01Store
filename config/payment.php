<?php

/*
|--------------------------------------------------------------------------
| Pemilihan gateway pembayaran
|--------------------------------------------------------------------------
| driver = auto      : Midtrans bila terkonfigurasi, lalu iPaymu, lalu manual
| driver = midtrans  : paksa Midtrans (jatuh ke manual bila kunci kosong)
| driver = ipaymu    : paksa iPaymu (jatuh ke manual bila kunci kosong)
| driver = manual    : virtual account simulasi bawaan aplikasi
|
| demo = tombol "simulasi pembayaran" untuk menuntaskan pesanan tanpa uang
|        sungguhan. Aktif otomatis di lingkungan local/testing, dan WAJIB
|        dimatikan atau dibiarkan kosong saat produksi.
*/

return [

    'driver' => env('PAYMENT_DRIVER', 'auto'),

    'demo' => (bool) env(
        'PAYMENT_DEMO_MODE',
        in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)
    ),

];
