@php
    // Bakul yang sedang memakai mode Pembeli melihat menu panel Pembeli.
    $role = $panelUser?->isBakul() && session('active_role') === 'pembeli'
        ? 'pembeli'
        : $panelUser?->role;

    $audit = [
        'super_admin' => [
            ['admin.dashboard', 'fa-gauge-high', 'Dasbor', ['admin.dashboard']],
            ['admin.payments.index', 'fa-money-check-dollar', 'Konfirmasi Bayar', ['admin.payments.*']],
            ['admin.orders.index', 'fa-receipt', 'Pesanan', ['admin.orders.*']],
            ['admin.users.index', 'fa-users', 'Pengguna', ['admin.users.*']],
            ['admin.mitra.index', 'fa-store', 'Mitra UMKM', ['admin.mitra.*']],
            ['admin.bakul.index', 'fa-people-carry-box', 'Bakul Ingser', ['admin.bakul.*']],
            ['admin.restock.index', 'fa-arrows-rotate', 'Restock', ['admin.restock.*']],
            ['admin.products.index', 'fa-box-open', 'Produk', ['admin.products.*']],
            ['admin.categories.index', 'fa-tags', 'Kategori', ['admin.categories.*']],
            ['admin.regions.index', 'fa-map-location-dot', 'Wilayah', ['admin.regions.*']],
            ['admin.settlements.index', 'fa-hand-holding-dollar', 'Setoran', ['admin.settlements.*']],
            ['admin.fees.index', 'fa-percent', 'Biaya Layanan', ['admin.fees.*']],
            ['admin.settings.index', 'fa-gear', 'Pengaturan', ['admin.settings.*']],
            ['admin.database.index', 'fa-database', 'Basis Data', ['admin.database.*']],
            ['admin.reports.index', 'fa-file-export', 'Laporan Ekspor', ['admin.reports.*']],
        ],
        'mitra' => [
            ['mitra.dashboard', 'fa-gauge-high', 'Dasbor', ['mitra.dashboard']],
            ['mitra.products.index', 'fa-box-open', 'Produk', ['mitra.products.*', 'mitra.price-options.*']],
            ['mitra.partnerships.index', 'fa-handshake', 'Kemitraan', ['mitra.partnerships.*']],
            ['mitra.restock.index', 'fa-arrows-rotate', 'Permintaan Restock', ['mitra.restock.*']],
            ['mitra.returns.index', 'fa-rotate-left', 'Retur Barang', ['mitra.returns.*']],
            ['mitra.distributions.index', 'fa-truck-ramp-box', 'Kirim Stok', ['mitra.distributions.*']],
            ['mitra.orders.index', 'fa-receipt', 'Pesanan', ['mitra.orders.*']],
            ['mitra.settlements.index', 'fa-hand-holding-dollar', 'Setoran Bakul', ['mitra.settlements.*']],
            ['mitra.shop.edit', 'fa-store', 'Profil Toko', ['mitra.shop.*', 'mitra.banks.*']],
        ],
        'bakul' => [
            ['bakul.dashboard', 'fa-gauge-high', 'Dasbor', ['bakul.dashboard']],
            ['bakul.reels.index', 'fa-clapperboard', 'Reels Promosi', ['bakul.reels.*']],
            ['bakul.etalase.index', 'fa-store', 'Etalase', ['bakul.etalase.*']],
            ['bakul.offline-sales.index', 'fa-basket-shopping', 'Penjualan Luar', ['bakul.offline-sales.*']],
            ['bakul.returns.index', 'fa-rotate-left', 'Retur Barang', ['bakul.returns.*']],
            ['bakul.restock.index', 'fa-boxes-stacked', 'Restock Stok', ['bakul.restock.*']],
            ['bakul.partnerships.index', 'fa-handshake', 'Kemitraan', ['bakul.partnerships.*']],
            ['bakul.orders.index', 'fa-receipt', 'Pesanan', ['bakul.orders.*']],
            ['bakul.payments.index', 'fa-money-check-dollar', 'Konfirmasi Bayar', ['bakul.payments.*']],
            ['bakul.settlements.index', 'fa-hand-holding-dollar', 'Setoran', ['bakul.settlements.*']],
            ['bakul.shop.edit', 'fa-gear', 'Profil Toko', ['bakul.shop.*', 'bakul.banks.*']],
        ],
        'pembeli' => [
            ['buyer.dashboard', 'fa-gauge-high', 'Dasbor', ['buyer.dashboard']],
            ['buyer.orders.index', 'fa-receipt', 'Pesanan', ['buyer.orders.*']],
            ['buyer.wishlist.index', 'fa-heart', 'Wishlist', ['buyer.wishlist.*']],
            ['buyer.addresses.index', 'fa-location-dot', 'Alamat', ['buyer.addresses.*']],
            ['buyer.notifications.index', 'fa-bell', 'Notifikasi', ['buyer.notifications.*']],
            ['buyer.profile.edit', 'fa-user-gear', 'Profil', ['buyer.profile.*']],
        ],
    ];

    $links = $audit[$role] ?? $audit['pembeli'];
@endphp

<nav class="side__nav" aria-label="Menu panel">
    @foreach ($links as [$routeName, $icon, $label, $patterns])
        <a href="{{ route($routeName) }}" class="{{ active_route($patterns) }}" data-tour="{{ Str::slug($label) }}">
            <i class="fa-solid {{ $icon }}"></i>
            <span>{{ $label }}</span>
        </a>
    @endforeach
</nav>
