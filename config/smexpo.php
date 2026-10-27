<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Domain SMEXPO
|--------------------------------------------------------------------------
| Semua nilai yang dipakai bersama oleh controller, validasi, dan tampilan
| diletakkan di sini agar tidak ada duplikasi aturan bisnis.
*/

return [

    'brand' => [
        'name' => 'SMEXPO',
        'tagline' => 'Marketplace UMKM Binaan Pertamina',
    ],

    /*
    | Daftar provinsi & kabupaten/kota untuk filter lokasi dan alamat.
    */
    'provinces' => [
        'DKI Jakarta' => ['Jakarta Pusat', 'Jakarta Barat', 'Jakarta Selatan', 'Jakarta Timur', 'Jakarta Utara', 'Kabupaten Kepulauan Seribu'],
        'Jawa Barat' => ['Bandung', 'Kabupaten Bandung', 'Kabupaten Bandung Barat', 'Bogor', 'Kabupaten Bogor', 'Depok', 'Bekasi', 'Kabupaten Bekasi', 'Tasikmalaya', 'Cimahi', 'Sukabumi'],
        'Jawa Tengah' => ['Semarang', 'Surakarta', 'Kabupaten Purbalingga', 'Kabupaten Magelang', 'Kabupaten Karanganyar', 'Kabupaten Pati', 'Kabupaten Banyumas', 'Kudus'],
        'DI Yogyakarta' => ['Yogyakarta', 'Kabupaten Bantul', 'Kabupaten Sleman', 'Kabupaten Gunungkidul', 'Kabupaten Kulon Progo'],
        'Jawa Timur' => ['Surabaya', 'Kabupaten Sidoarjo', 'Kabupaten Malang', 'Malang', 'Pasuruan', 'Kabupaten Tuban', 'Madiun', 'Kabupaten Jember', 'Kediri', 'Banyuwangi'],
        'Banten' => ['Kabupaten Tangerang', 'Tangerang Selatan', 'Tangerang', 'Serang', 'Cilegon'],
        'Bali' => ['Denpasar', 'Kabupaten Gianyar', 'Kabupaten Klungkung', 'Kabupaten Badung', 'Kabupaten Tabanan', 'Kabupaten Buleleng'],
        'Nusa Tenggara Barat' => ['Mataram', 'Kabupaten Lombok Barat', 'Kabupaten Lombok Timur', 'Bima'],
        'Aceh' => ['Banda Aceh', 'Kabupaten Aceh Tamiang', 'Kabupaten Aceh Besar', 'Lhokseumawe'],
        'Sumatera Utara' => ['Medan', 'Kabupaten Deli Serdang', 'Pematangsiantar', 'Binjai'],
        'Sumatera Barat' => ['Padang', 'Bukittinggi', 'Kabupaten Agam'],
        'Riau' => ['Pekanbaru', 'Dumai', 'Kabupaten Kampar'],
        'Sumatera Selatan' => ['Palembang', 'Lubuklinggau', 'Kabupaten Ogan Ilir'],
        'Bengkulu' => ['Bengkulu', 'Kabupaten Rejang Lebong'],
        'Lampung' => ['Bandar Lampung', 'Metro', 'Kabupaten Lampung Selatan'],
        'Kalimantan Timur' => ['Balikpapan', 'Samarinda', 'Kabupaten Penajam Paser Utara', 'Bontang'],
        'Kalimantan Selatan' => ['Banjarbaru', 'Banjarmasin', 'Kabupaten Tanah Laut'],
        'Kalimantan Barat' => ['Pontianak', 'Singkawang'],
        'Sulawesi Selatan' => ['Makassar', 'Parepare', 'Kabupaten Gowa'],
        'Sulawesi Utara' => ['Manado', 'Bitung', 'Tomohon'],
        'Papua' => ['Jayapura', 'Kabupaten Mimika'],
    ],

    /*
    | Metode pembayaran (mockup virtual account).
    */
    'payment_channels' => [
        'BRIVA' => ['label' => 'BRIVA', 'channel' => 'BRI', 'prefix' => '88888', 'color' => '#00529C', 'hint' => 'Virtual Account BRI'],
        'BNI' => ['label' => 'BNI', 'channel' => 'BNI', 'prefix' => '98888', 'color' => '#F15A23', 'hint' => 'Virtual Account BNI'],
        'Mandiri' => ['label' => 'Mandiri', 'channel' => 'Mandiri', 'prefix' => '88888', 'color' => '#003D79', 'hint' => 'Virtual Account Mandiri'],
        'PermataBank' => ['label' => 'PermataBank', 'channel' => 'Permata', 'prefix' => '77888', 'color' => '#00843D', 'hint' => 'Virtual Account Permata'],
    ],

    /*
    | Kurir pengiriman beserta tarif mockup per toko.
    */
    'couriers' => [
        'gojek' => ['label' => 'Gojek', 'service' => 'Instant', 'cost' => 18000, 'etd' => '1-3 jam', 'color' => '#00AA13'],
        'grab' => ['label' => 'GrabExpress', 'service' => 'Same Day', 'cost' => 16000, 'etd' => '3-6 jam', 'color' => '#00B14F'],
        'deliveree' => ['label' => 'Deliveree', 'service' => 'Cargo', 'cost' => 24000, 'etd' => '1-2 hari', 'color' => '#F58220'],
        'jne' => ['label' => 'JNE', 'service' => 'Reguler', 'cost' => 12000, 'etd' => '2-4 hari', 'color' => '#0B3B8C'],
    ],

    'banks' => ['BRI', 'BNI', 'Mandiri', 'PermataBank', 'BCA', 'BSI', 'CIMB Niaga', 'Danamon'],

    /*
    | Cloudflare Turnstile. Selama kunci belum diisi, validasi captcha
    | dilewati agar alur login tetap bisa dicoba di lingkungan lokal.
    */
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
    ],

    /*
    | Status pesanan untuk kebutuhan tampilan (label & warna badge).
    */
    'order_tabs' => [
        'all' => 'Semua',
        'pending_payment' => 'Belum bayar',
        'waiting_confirmation' => 'Menunggu konfirmasi',
        'packing' => 'Sedang dikemas',
        'shipped' => 'Dikirim',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ],

    /*
    | Aturan unggah avatar: JPG/JPEG/PNG, maksimal 1 MB, maksimal 300x300 px.
    */
    'avatar' => [
        'max_kb' => 1024,
        'max_width' => 300,
        'max_height' => 300,
        'mimes' => ['jpg', 'jpeg', 'png'],
    ],
];
