<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#04141d">
    <meta name="description" content="@yield('meta_description', 'SMEXPO Pertamina — marketplace produk UMKM binaan Pertamina. Belanja fashion, makanan, craft, homedecor, body care, dan souvenir asli Indonesia.')">

    <title>@yield('title', 'SMEXPO — Marketplace UMKM Binaan Pertamina')</title>

    <link rel="icon" type="image/png" href="{{ asset('assets/img/smexpo-logo.png') }}">

    {{-- Font --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Bootstrap 5 & FontAwesome lewat CDN (tanpa NPM/Vite) --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

    {{-- Aset lokal. Cache-busting memakai filemtime agar browser selalu memuat versi
         terbaru begitu file berubah — tanpa perlu mengubah ?v= secara manual saat deploy. --}}
    <link href="{{ asset('assets/css/app.css') }}?v={{ @filemtime(public_path('assets/css/app.css')) ?: '1' }}" rel="stylesheet">

    @stack('styles')
</head>
<body class="@yield('body_class')">

    @include('partials.navbar')

    <main>
        @include('partials.flash')
        @yield('content')
    </main>

    @include('partials.footer')

    {{-- Navigasi bawah khusus mobile --}}
    <nav class="mobile-dock" aria-label="Navigasi utama mobile">
        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">
            <i class="fa-solid fa-house"></i><span>Beranda</span>
        </a>
        <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'active' : '' }}">
            <i class="fa-solid fa-table-cells-large"></i><span>Kategori</span>
        </a>
        <a href="{{ route('cart.index') }}" class="{{ request()->routeIs('cart.*') ? 'active' : '' }}">
            <i class="fa-solid fa-bag-shopping"></i><span>Keranjang</span>
            @if (($cartCount ?? 0) > 0)
                <em class="dock-badge">{{ $cartCount }}</em>
            @endif
        </a>
        <a href="{{ auth()->check() ? route('account.orders.index') : route('login') }}" class="{{ request()->routeIs('account.orders.*') ? 'active' : '' }}">
            <i class="fa-solid fa-receipt"></i><span>Pesanan</span>
        </a>
        <a href="{{ auth()->check() ? route('account.dashboard') : route('login') }}" class="{{ request()->routeIs('account.*') ? 'active' : '' }}">
            <i class="fa-solid fa-user"></i><span>Akun</span>
        </a>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets/js/app.js') }}?v={{ @filemtime(public_path('assets/js/app.js')) ?: '1' }}"></script>

    @stack('scripts')
</body>
</html>
