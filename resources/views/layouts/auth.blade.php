<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F7941D">
    <title>@yield('title', 'Masuk') — {{ $brandName }}</title>

    <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/zyura.css') }}?v={{ @filemtime(public_path('assets/css/zyura.css')) ?: '1' }}" rel="stylesheet">
</head>
<body>
    <div class="auth-shell">
        <section class="auth-art">
            <a href="{{ route('home') }}" class="brand" data-no-instant>
                @include('partials.brand-mark', ['size' => 40])
                <span>
                    <span class="brand__text">ZYURA<span>01</span> STORE</span>
                    <span class="brand__tag">Makanan Lezat, Belanja Jadi Mudah!</span>
                </span>
            </a>

            <div>
                <h1>Jualan UMKM Brebes, jadi gampang untuk semua.</h1>
                <div class="bullets">
                    <div><i class="fa-solid fa-circle-check"></i><span>Katalog transparan: produk, toko Bakul, dan asal Mitra terlihat jelas.</span></div>
                    <div><i class="fa-solid fa-circle-check"></i><span>Kemitraan dua persetujuan dengan opsi harga dari Mitra UMKM.</span></div>
                    <div><i class="fa-solid fa-circle-check"></i><span>Konfirmasi bayar transfer, QRIS, atau e-wallet — verifikasi satu klik.</span></div>
                </div>
            </div>

            <p class="small" style="color:#6B4226;margin:0;">Platform pemasaran & pemesanan UMKM makanan Kabupaten Brebes.</p>
        </section>

        <section class="auth-form-wrap">
            <div class="auth-card">
                <a href="{{ route('home') }}" class="brand" data-no-instant>
                    @include('partials.brand-mark', ['size' => 34])
                    <span class="brand__text">ZYURA<span>01</span></span>
                </a>
                @include('partials.flash')
                @yield('content')
            </div>
        </section>
    </div>

    <script src="{{ asset('assets/js/vendor/sweetalert2.all.min.js') }}?v={{ @filemtime(public_path('assets/js/vendor/sweetalert2.all.min.js')) ?: '1' }}" defer></script>
    <script src="{{ asset('assets/js/zyura.js') }}?v={{ @filemtime(public_path('assets/js/zyura.js')) ?: '1' }}" defer></script>
</body>
</html>
