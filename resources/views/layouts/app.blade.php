<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F7941D">
    @auth
        <meta name="user-id" content="{{ auth()->id() }}">
    @endauth
    <meta name="description" content="@yield('meta_description', 'ZYURA01 Store — platform pemasaran dan pemesanan produk UMKM makanan Kabupaten Brebes. Katalog transparan, kemitraan Bakul Ingser, bayar transfer/QRIS/e-wallet.')">
    <title>@yield('title', 'ZYURA01 Store — Makanan Lezat, Belanja Jadi Mudah!')</title>

    <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

    <link href="{{ asset('assets/css/zyura.css') }}?v={{ @filemtime(public_path('assets/css/zyura.css')) ?: '1' }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="has-dock @yield('body_class')">
    <div class="topbar">
        <div class="wrap">
            <span><i class="fa-solid fa-truck-fast"></i> Gratis ongkir Brebes untuk pesanan di atas Rp 150.000</span>
            <a href="https://wa.me/6288237166905" target="_blank" rel="noopener" class="nowrap"><i class="fa-brands fa-whatsapp"></i> Customer service: 0882-3716-6905</a>
        </div>
    </div>

    @include('partials.navbar')

    <main>
        <div class="wrap">
            @include('partials.flash')
        </div>
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.dock')
    @include('partials.cs-whatsapp', ['dockOffset' => true])

    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js" defer></script>
    <script src="{{ asset('assets/js/wysiwyg.js') }}?v={{ @filemtime(public_path('assets/js/wysiwyg.js')) ?: '1' }}" defer></script>
    <script src="{{ asset('assets/js/vendor/sweetalert2.all.min.js') }}?v={{ @filemtime(public_path('assets/js/vendor/sweetalert2.all.min.js')) ?: '1' }}" defer></script>
    <script src="{{ asset('assets/js/zyura.js') }}?v={{ @filemtime(public_path('assets/js/zyura.js')) ?: '1' }}" defer></script>
    @include('partials.ai-assistant')
    @stack('scripts')
</body>
</html>
