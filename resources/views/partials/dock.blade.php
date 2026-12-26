<nav class="dock" aria-label="Navigasi bawah">
    <a href="{{ route('home') }}" class="{{ active_route('home') }}">
        <i class="fa-solid fa-house"></i><span>Beranda</span>
    </a>
    <a href="{{ route('catalog.index') }}" class="{{ active_route('catalog.*') }}">
        <i class="fa-solid fa-table-cells-large"></i><span>Katalog</span>
    </a>
    <a href="{{ route('reels.index') }}" class="{{ active_route('reels.*') }}">
        <i class="fa-solid fa-clapperboard"></i><span>Reels</span>
    </a>
    <a href="{{ route('cart.index') }}" class="{{ active_route('cart.*') }}">
        <i class="fa-solid fa-basket-shopping"></i><span>Keranjang</span>
        @if (($cartCount ?? 0) > 0)
            <span class="bubble">{{ $cartCount }}</span>
        @endif
    </a>
    <a href="{{ auth()->check() ? route('buyer.orders.index') : route('login') }}" class="{{ active_route('buyer.orders.*') }}">
        <i class="fa-solid fa-receipt"></i><span>Pesanan</span>
    </a>
    <a href="{{ auth()->check() ? user_role_dashboard() : route('login') }}" class="{{ active_route(['buyer.*', 'mitra.*', 'bakul.*', 'admin.*']) }}">
        <i class="fa-solid fa-user"></i><span>Akun</span>
    </a>
</nav>
