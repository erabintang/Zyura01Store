@php
    $pendingStores = \App\Models\Store::where('status', 'pending')->count();
@endphp

<aside class="account-side">
    <div class="account-user">
        <img src="{{ auth()->user()->avatarUrl() }}" alt="Foto admin">
        <div class="min-w-0">
            <h3 class="text-truncate">{{ auth()->user()->name }}</h3>
            <p class="text-truncate"><i class="fa-solid fa-shield-halved me-1"></i> Super Admin</p>
        </div>
    </div>

    <nav class="account-menu" aria-label="Menu admin">
        <div class="group-label">Ringkasan</div>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-gauge-high"></i> Dashboard
        </a>

        <div class="group-label">Kelola</div>
        <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
            <i class="fa-solid fa-users"></i> Pengguna
        </a>
        <a href="{{ route('admin.stores.index') }}" class="{{ request()->routeIs('admin.stores.*') ? 'active' : '' }}">
            <i class="fa-solid fa-store"></i> Toko
            @if ($pendingStores > 0)<span class="count">{{ $pendingStores }}</span>@endif
        </a>
        <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
            <i class="fa-solid fa-tags"></i> Kategori
        </a>
        <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
            <i class="fa-solid fa-box-open"></i> Produk
        </a>
        <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
            <i class="fa-solid fa-receipt"></i> Pesanan
        </a>

        <div class="group-label">Lainnya</div>
        <a href="{{ route('home') }}">
            <i class="fa-solid fa-house"></i> Lihat Situs
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-100 text-start border-0 bg-transparent account-logout" style="padding:8px 10px;font-size:12.5px;color:#46525f;border-radius:8px;">
                <i class="fa-solid fa-arrow-right-from-bracket me-2" style="color:#8b96a3;"></i> Keluar
            </button>
        </form>
    </nav>
</aside>
