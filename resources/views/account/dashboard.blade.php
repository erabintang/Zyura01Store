@extends('layouts.account')

@section('title', 'Akun Saya | SMEXPO')
@section('account_title', 'Dashboard')

@section('account_content')
    <div class="panel mb-3">
        <div class="panel-body d-flex flex-wrap align-items-center gap-3">
            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}"
                 style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:3px solid #fdf5e4;">
            <div class="flex-grow-1">
                <div class="text-muted-sm">Selamat datang kembali,</div>
                <h1 class="mb-1" style="font-size:19px;font-weight:800;">{{ $user->name }}</h1>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="badge bg-brand">{{ $user->isSeller() ? 'Penjual' : 'Pembeli' }}</span>
                    <span class="text-muted-sm"><i class="fa-regular fa-envelope me-1"></i>{{ $user->email }}</span>
                    @if ($user->phone)
                        <span class="text-muted-sm"><i class="fa-solid fa-phone me-1"></i>{{ $user->phone }}</span>
                    @endif
                </div>
            </div>
            <a href="{{ route('account.profile.edit') }}" class="btn btn-ghost btn-sm">
                <i class="fa-regular fa-pen-to-square me-1"></i> Ubah Profil
            </a>
        </div>
    </div>

    <div class="row g-2 g-md-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="panel h-100">
                <div class="panel-body py-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted-sm">Pesanan aktif</div>
                            <div style="font-size:22px;font-weight:800;color:var(--navy);">{{ $activeCount }}</div>
                        </div>
                        <i class="fa-solid fa-box" style="font-size:20px;color:var(--gold)"></i>
                    </div>
                    <a href="{{ route('account.orders.index') }}" class="link-all" style="font-size:11px;">Lihat pesanan</a>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="panel h-100">
                <div class="panel-body py-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted-sm">Belum bayar</div>
                            <div style="font-size:22px;font-weight:800;color:var(--navy);">{{ $counts['pending_payment'] ?? 0 }}</div>
                        </div>
                        <i class="fa-solid fa-wallet" style="font-size:20px;color:var(--gold)"></i>
                    </div>
                    <a href="{{ route('account.orders.index', ['status' => 'pending_payment']) }}" class="link-all" style="font-size:11px;">Bayar sekarang</a>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="panel h-100">
                <div class="panel-body py-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted-sm">Wishlist</div>
                            <div style="font-size:22px;font-weight:800;color:var(--navy);">{{ $wishlistCount }}</div>
                        </div>
                        <i class="fa-regular fa-heart" style="font-size:20px;color:var(--gold)"></i>
                    </div>
                    <a href="{{ route('account.wishlist.index') }}" class="link-all" style="font-size:11px;">Lihat wishlist</a>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="panel h-100">
                <div class="panel-body py-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted-sm">Alamat tersimpan</div>
                            <div style="font-size:22px;font-weight:800;color:var(--navy);">{{ $addressCount }}</div>
                        </div>
                        <i class="fa-solid fa-location-dot" style="font-size:20px;color:var(--gold)"></i>
                    </div>
                    <a href="{{ route('account.addresses.index') }}" class="link-all" style="font-size:11px;">Kelola alamat</a>
                </div>
            </div>
        </div>
    </div>

    <div class="panel mb-3">
        <div class="panel-head">
            <h2 class="panel-title">Pesanan Terakhir</h2>
            <a href="{{ route('account.orders.index') }}" class="link-all">Semua Pesanan <i class="fa-solid fa-chevron-right"></i></a>
        </div>
        <div class="panel-body py-1">
            @forelse ($recentOrders as $order)
                <div class="cart-row align-items-center">
                    <img src="{{ asset($order->items->first()->product_image ?? 'assets/img/products/p01.jpg') }}"
                         alt="{{ $order->items->first()->product_name ?? 'Produk' }}" class="cart-thumb" style="width:56px;height:56px;">
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <strong style="font-size:12px;">{{ $order->order_number }}</strong>
                            <span class="badge bg-{{ $order->statusColor() }}">{{ $order->statusLabel() }}</span>
                        </div>
                        <div class="text-muted-sm text-truncate">{{ $order->items->first()->product_name ?? '-' }}</div>
                        <div class="text-muted-sm">{{ tanggal_id($order->created_at) }} · {{ $order->store?->name }}</div>
                    </div>
                    <div class="text-end">
                        <strong style="font-size:13px;">{{ rupiah($order->total) }}</strong>
                        <div><a href="{{ route('account.orders.show', $order) }}" class="link-all" style="font-size:11px;">Detail</a></div>
                    </div>
                </div>
            @empty
                <div class="empty-state py-4">
                    <div class="icon"><i class="fa-solid fa-box-open"></i></div>
                    <h4>Belum ada pesanan</h4>
                    <p>Mulai belanja produk UMKM binaan Pertamina.</p>
                    <a href="{{ route('products.index') }}" class="btn btn-brand btn-sm">Mulai Belanja</a>
                </div>
            @endforelse
        </div>
    </div>

    <div class="row g-2 g-md-3">
        <div class="col-md-6">
            <div class="panel h-100">
                <div class="panel-head"><h2 class="panel-title">Rekening &amp; Pembayaran</h2></div>
                <div class="panel-body">
                    <p class="text-muted-sm mb-2">Simpan rekening untuk pengembalian dana dan pencairan.</p>
                    <div class="d-flex align-items-center justify-content-between">
                        <span style="font-size:12.5px;"><i class="fa-solid fa-building-columns me-1" style="color:var(--gold)"></i> {{ $bankCount }} rekening tersimpan</span>
                        <a href="{{ route('account.banks.index') }}" class="btn btn-ghost btn-sm">Kelola</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="panel h-100">
                <div class="panel-head"><h2 class="panel-title">Kotak Masuk</h2></div>
                <div class="panel-body">
                    <p class="text-muted-sm mb-2">Chat penjual dan ulasan produk Anda.</p>
                    <div class="d-flex gap-2">
                        <a href="{{ route('account.inbox.chats') }}" class="btn btn-ghost btn-sm flex-fill"><i class="fa-regular fa-comments me-1"></i> Chat</a>
                        <a href="{{ route('account.inbox.reviews') }}" class="btn btn-ghost btn-sm flex-fill"><i class="fa-regular fa-star me-1"></i> Ulasan</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
