<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Domain ZYURA01 Store
|--------------------------------------------------------------------------
| Satu sumber aturan bisnis untuk controller, service, validasi dan view.
| Perubahan yang bisa diatur admin disimpan di tabel `settings`
| (lihat App\Services\SettingService) dengan nilai di bawah sebagai default.
*/

return [

    'brand' => [
        'name'    => 'ZYURA01 Store',
        'tagline' => 'Makanan Lezat, Belanja Jadi Mudah!',
        'color'   => '#F7941D',
        'dark'    => '#3E2415',
        'cream'   => '#FFF7EC',
        'green'   => '#6DA544',
    ],

    /*
    | Alamat publik untuk tautan di email. Aplikasi tetap memakai origin
    | request untuk halaman web, jadi lokal (127.0.0.1:8001) dan domain
    | publik bisa berjalan berdampingan dengan kode yang sama.
    */
    'public_url' => env('PUBLIC_URL', 'https://zyura01store.web.id'),

    /*
    | Empat peran platform.
    */
    'roles' => [
        'super_admin' => 'Admin Web',
        'mitra'       => 'Mitra UMKM',
        'bakul'       => 'Bakul Ingser',
        'pembeli'     => 'Pembeli',
    ],

    /*
    | Biaya layanan platform Rp 500 – Rp 5.000.
    | Semakin besar nilai transaksi, semakin mendekati batas atas.
    */
    'platform_fee' => [
        'min'       => (int) env('PLATFORM_FEE_MIN', 500),
        'max'       => (int) env('PLATFORM_FEE_MAX', 5000),
        'threshold' => 500_000,
    ],

    /*
    | Database lokal milik proyek: mesin & data MariaDB disimpan di storage/mysql
    | dan dinyalakan otomatis oleh App\Services\DatabaseRunner.
    */
    'database' => [
        'autostart' => (bool) env('ZYURA_DB_AUTOSTART', true),
        'basedir'   => env('ZYURA_MYSQL_BASEDIR'),
        'datadir'   => env('ZYURA_MYSQL_DATADIR'),
    ],

    'regions' => [
        'Kabupaten Brebes' => [
            'Brebes', 'Bumiayu', 'Ketanggungan', 'Larangan', 'Bulakamba',
            'Tanjung', 'Losari', 'Banjarharjo', 'Kersana', 'Songgom',
            'Jatibarang', 'Salem', 'Sirampog', 'Tonjong', 'Paguyangan',
            'Bantarkawung', 'Wanasari',
        ],
        'Kabupaten Tegal'   => ['Slawi', 'Adiwerna', 'Talang', 'Kota Tegal'],
        'Kabupaten Pemalang' => ['Comal', 'Ulujami', 'Kota Pemalang'],
        'Lainnya'           => ['Luar Wilayah'],
    ],

    'categories' => [
        ['Snack & Cemilan',    'fa-cookie-bite',  '#F7941D'],
        ['Kue & Roti',         'fa-bread-slice',  '#B8860B'],
        ['Frozen Food',        'fa-snowflake',    '#0096C7'],
        ['Bumbu & Rempah',     'fa-pepper-hot',   '#E63946'],
        ['Minuman & Jus',      'fa-bottle-water', '#2D6A4F'],
        ['Makanan Ringan',     'fa-bowl-rice',    '#6B4226'],
        ['Olahan Ikan & Laut', 'fa-fish',         '#1E6091'],
        ['Hampers & Parsel',   'fa-gift',         '#9B5DE5'],
    ],

    'partnership_status' => [
        'pending'   => 'Menunggu Mitra',
        'approved'  => 'Menunggu Persetujuan Bakul',
        'rejected'  => 'Ditolak',
        'active'    => 'Aktif',
        'suspended' => 'Ditangguhkan',
        'terminated' => 'Berakhir',
    ],

    'order_status' => [
        'pending_payment'      => 'Menunggu Pembayaran',
        'waiting_confirmation' => 'Bukti Terkirim',
        'processing'           => 'Diproses',
        'shipped'              => 'Dikirim',
        'completed'            => 'Selesai',
        'cancelled'            => 'Dibatalkan',
    ],

    'order_status_colors' => [
        'pending_payment'      => 'warning',
        'waiting_confirmation' => 'info',
        'processing'           => 'primary',
        'shipped'              => 'brand',
        'completed'            => 'success',
        'cancelled'            => 'danger',
    ],

    /*
    | Metode konfirmasi pembayaran manual (accordion).
    */
    'payment_methods' => [
        'bank_transfer' => ['label' => 'Transfer Bank', 'icon' => 'fa-building-columns'],
        'qris'          => ['label' => 'QRIS',          'icon' => 'fa-qrcode'],
        'ewallet'       => ['label' => 'E-Wallet (VA)', 'icon' => 'fa-wallet'],
    ],

    'banks' => [
        'BRI', 'BNI', 'Mandiri', 'BCA', 'BSI',
        'CIMB Niaga', 'Danamon', 'PermataBank', 'BTN',
    ],

    'ewallets' => [
        'OVO'       => ['label' => 'OVO',       'color' => '#4C3494'],
        'DANA'      => ['label' => 'DANA',      'color' => '#118EEA'],
        'GoPay'     => ['label' => 'GoPay',     'color' => '#00AA13'],
        'ShopeePay' => ['label' => 'ShopeePay', 'color' => '#EE4D2D'],
    ],

    'margin_options' => [5, 10, 15, 20, 25, 30],

    /*
    | Form builder konfirmasi pembayaran (dapat diubah admin lewat Settings).
    */
    'payment_form_fields' => [
        ['key' => 'sender_name', 'label' => 'Nama Pengirim',              'type' => 'text',     'required' => true],
        ['key' => 'sender_bank', 'label' => 'Bank / E-Wallet Pengirim',   'type' => 'text',     'required' => false],
        ['key' => 'amount',      'label' => 'Nominal yang Ditransfer',     'type' => 'number',   'required' => true],
        ['key' => 'notes',       'label' => 'Catatan (opsional)',          'type' => 'textarea', 'required' => false],
        ['key' => 'proof_file',  'label' => 'Bukti Transfer (JPG/PNG/PDF)', 'type' => 'file',     'required' => true],
    ],

    'upload' => [
        'avatar' => ['max_kb' => 2048, 'mimes' => ['jpg', 'jpeg', 'png', 'webp']],
        'product' => ['max_kb' => 4096, 'mimes' => ['jpg', 'jpeg', 'png', 'webp']],
        'payment_proof' => ['max_kb' => 4096, 'mimes' => ['jpg', 'jpeg', 'png', 'pdf']],
        'qris' => ['max_kb' => 2048, 'mimes' => ['jpg', 'jpeg', 'png', 'webp']],
    ],

    'couriers' => [
        'jne'     => ['label' => 'JNE Reguler',   'etd' => '2-4 hari', 'cost' => 12000],
        'jnt'     => ['label' => 'J&T Express',   'etd' => '1-3 hari', 'cost' => 10000],
        'sicepat' => ['label' => 'SiCepat',       'etd' => '1-2 hari', 'cost' => 11000],
        'pos'     => ['label' => 'POS Indonesia', 'etd' => '3-5 hari', 'cost' => 9000],
        'pickup'  => ['label' => 'Ambil & Bayar di Tempat', 'etd' => 'Hari ini', 'cost' => 0],
    ],

    'pagination' => [
        'public'  => 12,
        'panel'   => 15,
        'compact' => 8,
    ],

    /*
    | Kirim email secara sinkron (default) supaya langsung terlihat di Mailpit.
    | Ubah ke true bila queue worker tersedia.
    */
    'mail_queue' => (bool) env('ZYURA_MAIL_QUEUE', false),
];
