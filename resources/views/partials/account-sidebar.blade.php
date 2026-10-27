@php
    $user = auth()->user();
    $activeOrderCount = $user->orders()
        ->whereIn('status', ['pending_payment', 'waiting_confirmation', 'packing', 'shipped'])
        ->count();
@endphp

<aside class="account-side">
    <div class="account-user">
        <img src="{{ $user->avatarUrl() }}" alt="Foto {{ $user->name }}">
        <div class="min-w-0">
            <h3 class="text-truncate">{{ $user->name }}</h3>
            <p class="text-truncate">{{ $user->email }}</p>
        </div>
    </div>

    <nav class="account-menu" aria-label="Menu akun">
        <div class="group-label">Akun Saya</div>
        <a href="{{ route('account.profile.edit') }}" class="{{ request()->routeIs('account.profile.*') ? 'active' : '' }}">
            <i class="fa-regular fa-user"></i> Profil saya
        </a>
        <a href="{{ route('account.password.edit') }}" class="{{ request()->routeIs('account.password.*') ? 'active' : '' }}">
            <i class="fa-solid fa-lock"></i> Ubah password
        </a>
        <a href="{{ route('account.banks.index') }}" class="{{ request()->routeIs('account.banks.*') ? 'active' : '' }}">
            <i class="fa-solid fa-building-columns"></i> Rekening bank
        </a>
        <a href="{{ route('account.addresses.index') }}" class="{{ request()->routeIs('account.addresses.*') ? 'active' : '' }}">
            <i class="fa-solid fa-location-dot"></i> Daftar alamat
        </a>
        <a href="{{ route('account.wishlist.index') }}" class="{{ request()->routeIs('account.wishlist.*') ? 'active' : '' }}">
            <i class="fa-regular fa-heart"></i> Wishlist
        </a>

        <div class="group-label">Transaksi</div>
        <a href="{{ route('account.orders.index') }}" class="{{ request()->routeIs('account.orders.*') ? 'active' : '' }}">
            <i class="fa-solid fa-receipt"></i> Pesanan Saya
            @if ($activeOrderCount > 0)<span class="count">{{ $activeOrderCount }}</span>@endif
        </a>
        <a href="{{ route('account.inbox.chats') }}" class="{{ request()->routeIs('account.inbox.chat*') ? 'active' : '' }}">
            <i class="fa-regular fa-comments"></i> Kotak Masuk
        </a>
        <a href="{{ route('account.inbox.reviews') }}" class="{{ request()->routeIs('account.inbox.reviews') ? 'active' : '' }}">
            <i class="fa-regular fa-star"></i> Ulasan Saya
        </a>

        @if ($user->isAdmin())
            <div class="group-label">Administrasi</div>
            <a href="{{ route('admin.dashboard') }}">
                <i class="fa-solid fa-shield-halved"></i> Panel Admin
            </a>
        @endif

        @if ($user->isSeller())
            <div class="group-label">Penjual</div>
            <a href="{{ route('seller.dashboard') }}">
                <i class="fa-solid fa-gauge-high"></i> Dashboard Toko
            </a>
            <a href="{{ route('seller.products.index') }}">
                <i class="fa-solid fa-box-open"></i> Kelola Produk
            </a>
            <a href="{{ route('seller.orders.index') }}">
                <i class="fa-solid fa-receipt"></i> Pesanan Masuk
            </a>
            <a href="{{ route('seller.settings.edit') }}">
                <i class="fa-solid fa-sliders"></i> Pengaturan Toko
            </a>
            <a href="{{ route('stores.show', $user->store) }}">
                <i class="fa-solid fa-store"></i> Toko Saya
            </a>
        @else
            <div class="group-label">Penjual</div>
            <a href="{{ route('seller.create') }}">
                <i class="fa-solid fa-store"></i> Daftar Toko Gratis
            </a>
        @endif

        <div class="group-label">Keamanan</div>
        <a href="{{ route('account.delete') }}" class="{{ request()->routeIs('account.delete') ? 'active danger' : 'danger' }}">
            <i class="fa-regular fa-trash-can"></i> Hapus Akun
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-100 text-start border-0 bg-transparent account-logout" style="padding:8px 10px;font-size:12.5px;color:#46525f;border-radius:8px;">
                <i class="fa-solid fa-arrow-right-from-bracket me-2" style="color:#8b96a3;"></i> Keluar
            </button>
        </form>
    </nav>
</aside>
