@php
    $navCategories = ($categories ?? collect())->take(6);
    $cartItems = $cartCount ?? 0;
    $isSeller = auth()->check() && auth()->user()->isSeller();
    $isStoreSearch = request()->routeIs('stores.*');
@endphp

<header class="site-header">
    <div class="container">
        <div class="header-main">
            <a href="{{ route('home') }}" class="brand" aria-label="SMEXPO Beranda">
                <img src="{{ asset('assets/img/smexpo-logo.png') }}" alt="SMEXPO Pertamina" class="header-logo">
            </a>

            <div class="header-search">
                <form action="{{ $isStoreSearch ? route('stores.index') : route('products.index') }}" method="GET" role="search" class="search-form"
                      data-product-action="{{ route('products.index') }}" data-store-action="{{ route('stores.index') }}">
                    <div class="search-select">
                        <select name="filter" aria-label="Jenis pencarian" data-search-filter>
                            <option value="produk" @selected(! $isStoreSearch)>Cari Produk</option>
                            <option value="toko" @selected($isStoreSearch)>Cari Toko</option>
                        </select>
                        <i class="fa-solid fa-chevron-down"></i>
                    </div>
                    <span class="search-divider" aria-hidden="true"></span>
                    <input type="search" name="q" value="{{ request('q') }}"
                           placeholder="Beras organik murah" aria-label="Cari di SMEXPO" autocomplete="off">
                    <button type="submit" aria-label="Cari"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
            </div>

            <div class="header-actions">
                <a href="{{ route('cart.index') }}" class="header-cart" aria-label="Keranjang belanja">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span class="cart-badge">{{ $cartItems > 99 ? '99+' : $cartItems }}</span>
                </a>

                <span class="header-divider" aria-hidden="true"></span>

                @guest
                    <a href="{{ route('login') }}" class="btn-header-login">Login/Register</a>
                @endguest

                @auth
                    <div class="dropdown">
                        <a class="user-menu" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="{{ auth()->user()->avatarUrl() }}" alt="{{ auth()->user()->name }}">
                            <span class="u-name d-none d-xl-block">{{ Str::limit(auth()->user()->name, 12) }}</span>
                            <i class="fa-solid fa-chevron-down u-caret"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li class="px-3 py-2">
                                <strong class="d-block">{{ auth()->user()->name }}</strong>
                                <small class="text-muted">{{ auth()->user()->email }}</small>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            @if (auth()->user()->isAdmin())
                                <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-shield-halved me-2"></i>Panel Admin</a></li>
                            @endif
                            <li><a class="dropdown-item" href="{{ route('account.dashboard') }}"><i class="fa-solid fa-gauge me-2"></i>Akun Saya</a></li>
                            <li><a class="dropdown-item" href="{{ route('account.orders.index') }}"><i class="fa-solid fa-receipt me-2"></i>Pesanan Saya</a></li>
                            <li><a class="dropdown-item" href="{{ route('account.wishlist.index') }}"><i class="fa-regular fa-heart me-2"></i>Wishlist</a></li>
                            @if ($isSeller)
                                <li><a class="dropdown-item" href="{{ route('seller.dashboard') }}"><i class="fa-solid fa-gauge-high me-2"></i>Dashboard Toko</a></li>
                                <li><a class="dropdown-item" href="{{ route('stores.show', auth()->user()->store) }}"><i class="fa-solid fa-store me-2"></i>Toko Saya</a></li>
                            @else
                                <li><a class="dropdown-item" href="{{ route('seller.create') }}"><i class="fa-solid fa-store me-2"></i>Daftar Toko Gratis</a></li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="dropdown-item text-danger" type="submit"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i>Keluar</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endauth

                <a href="{{ route('products.index') }}" class="lang-flag" aria-label="Bahasa Indonesia" title="Bahasa Indonesia"></a>
            </div>
        </div>
    </div>

    {{-- Pencarian mobile --}}
    <div class="mobile-search d-xl-none">
        <div class="container">
            <form action="{{ route('products.index') }}" method="GET" role="search">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari produk UMKM…" aria-label="Cari produk">
                <button type="submit" aria-label="Cari"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
        </div>
    </div>

    {{-- Navigasi kategori --}}
    <div class="site-nav">
        <div class="container">
            <div class="site-nav-inner">
                <a href="{{ route('home') }}" class="nav-home {{ request()->routeIs('home') ? 'active' : '' }}" aria-label="Beranda">
                    <i class="fa-solid fa-house"></i>
                </a>
                @foreach ($navCategories as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                       class="nav-link-item {{ request('category') === $category->slug ? 'active' : '' }}">
                        {{ $category->name }}
                    </a>
                @endforeach
                <a href="{{ route('stores.index') }}" class="nav-link-item {{ request()->routeIs('stores.*') ? 'active' : '' }}">Toko</a>
                <a href="{{ route('products.index', ['hampers' => 1]) }}" class="nav-link-item {{ request('hampers') ? 'active' : '' }}">Hampers</a>
            </div>
        </div>
    </div>
</header>
