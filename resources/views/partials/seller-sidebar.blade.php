@php
    $store = auth()->user()->store;
    $pendingCount = \App\Models\Order::where('store_id', $store->id)
        ->where('status', \App\Models\Order::WAITING_CONFIRMATION)->count();
@endphp

<aside class="account-side">
    <div class="account-user">
        <img src="{{ $store->logo ? \Illuminate\Support\Facades\Storage::disk('public')->url($store->logo) : auth()->user()->avatarUrl() }}" alt="Logo {{ $store->name }}">
        <div class="min-w-0">
            <h3 class="text-truncate">{{ $store->name }}</h3>
            <p class="text-truncate"><i class="fa-solid fa-store me-1"></i> Panel Penjual</p>
        </div>
    </div>

    <nav class="account-menu" aria-label="Menu penjual">
        <div class="group-label">Toko Saya</div>
        <a href="{{ route('seller.dashboard') }}" class="{{ request()->routeIs('seller.dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-gauge-high"></i> Dashboard & Statistik
        </a>
        <a href="{{ route('seller.products.index') }}" class="{{ request()->routeIs('seller.products.*') ? 'active' : '' }}">
            <i class="fa-solid fa-box-open"></i> Produk Saya
        </a>
        <a href="{{ route('seller.orders.index') }}" class="{{ request()->routeIs('seller.orders.*') ? 'active' : '' }}">
            <i class="fa-solid fa-receipt"></i> Pesanan Masuk
            @if ($pendingCount > 0)<span class="count">{{ $pendingCount }}</span>@endif
        </a>
        <a href="{{ route('seller.settings.edit') }}" class="{{ request()->routeIs('seller.settings.*') ? 'active' : '' }}">
            <i class="fa-solid fa-sliders"></i> Pengaturan Toko
        </a>

        <div class="group-label">Pratinjau</div>
        <a href="{{ route('stores.show', $store) }}">
            <i class="fa-solid fa-store"></i> Lihat Toko Publik
        </a>

        <div class="group-label">Akun</div>
        <a href="{{ route('account.dashboard') }}">
            <i class="fa-regular fa-user"></i> Akun Saya
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-100 text-start border-0 bg-transparent account-logout" style="padding:8px 10px;font-size:12.5px;color:#46525f;border-radius:8px;">
                <i class="fa-solid fa-arrow-right-from-bracket me-2" style="color:#8b96a3;"></i> Keluar
            </button>
        </form>
    </nav>
</aside>
