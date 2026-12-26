<header class="site-header">
    <div class="wrap">
        <div class="nav">
            <a href="{{ route('home') }}" class="brand" aria-label="ZYURA01 Store — beranda">
                @include('partials.brand-mark', ['size' => 38])
                <span>
                    <span class="brand__text">ZYURA<span>01</span></span>
                    <span class="brand__tag">Store</span>
                </span>
            </a>

            <button class="icon-btn nav__toggle" type="button" data-nav-toggle aria-label="Buka menu" aria-expanded="false">
                <i class="fa-solid fa-bars"></i>
            </button>

            <nav class="nav__links" aria-label="Navigasi utama">
                <a href="{{ route('catalog.index') }}" class="{{ active_route('catalog.*') }}">Katalog</a>
                <a href="{{ route('reels.index') }}" class="{{ active_route('reels.*') }}"><i class="fa-solid fa-clapperboard" style="margin-right:4px;"></i>Reels</a>
                <a href="{{ route('pages.how') }}" class="{{ active_route('pages.how') }}">Cara Kerja</a>
                <a href="{{ route('pages.join-bakul') }}" class="{{ active_route('pages.join-bakul') }}">Gabung Bakul</a>
                <a href="{{ route('pages.about') }}" class="{{ active_route('pages.about') }}">Tentang</a>
            </nav>

            <form class="nav__search" method="GET" action="{{ route('catalog.index') }}" role="search">
                <i class="fa-solid fa-magnifying-glass icon" aria-hidden="true"></i>
                <label class="sr-only" for="nav-q">Cari produk</label>
                <input id="nav-q" type="search" name="q" value="{{ request()->routeIs('catalog.*') ? request('q') : '' }}"
                       placeholder="Cari keripik, sambal, hampers…" autocomplete="off">
            </form>

            <div class="nav__actions">
                <a href="{{ route('cart.index') }}" class="icon-btn" title="Keranjang" aria-label="Keranjang">
                    <i class="fa-solid fa-basket-shopping"></i>
                    @if (($cartCount ?? 0) > 0)
                        <span class="bubble" data-cart-count>{{ $cartCount }}</span>
                    @endif
                </a>

                @auth
                    <a href="{{ route('buyer.notifications.index') }}" class="icon-btn" title="Notifikasi" aria-label="Notifikasi">
                        <i class="fa-regular fa-bell"></i>
                        <span class="bubble" data-notif-count @if (($notifCount ?? 0) <= 0) style="display:none" @endif>{{ $notifCount ?? 0 }}</span>
                    </a>
                    <a href="{{ user_role_dashboard() }}" class="btn btn--sm btn--outline" title="Panel saya">
                        <span class="avatar" style="width:24px;height:24px;font-size:10px;">{{ initials(auth()->user()->name) }}</span>
                        <span class="nowrap">{{ Str::of(auth()->user()->name)->words(1, '') }}</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn--sm btn--ghost">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn--sm">Daftar</a>
                @endauth
            </div>
        </div>
    </div>

    @if (($categories ?? collect())->isNotEmpty())
        <div class="cat-bar">
            <div class="wrap">
                <a href="{{ route('catalog.index') }}" class="{{ request()->routeIs('catalog.index') && ! request('kategori') ? 'active' : '' }}">Semua produk</a>
                @foreach ($categories as $category)
                    <a href="{{ route('catalog.category', $category->slug) }}"
                       class="{{ request()->routeIs('catalog.category') && request()->route('category')?->id === $category->id ? 'active' : '' }}">
                        {{ $category->name }}
                    </a>
                @endforeach
                <a href="{{ route('catalog.index', ['tersedia' => 1]) }}">Stok siap kirim</a>
            </div>
        </div>
    @endif
</header>
