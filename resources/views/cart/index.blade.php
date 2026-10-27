@extends('layouts.app')

@section('title', 'Keranjang Belanja | SMEXPO')

@php
    $channels = config('smexpo.payment_channels');
    $couriers = config('smexpo.couriers');
@endphp

@section('content')
    <div class="container">
        <nav class="crumbs" aria-label="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Keranjang</span>
        </nav>

        <div class="page-head">
            <h1 class="page-title">Keranjang Belanja</h1>
            <p class="page-desc">Periksa kembali produk pilihan Anda sebelum melanjutkan ke pembayaran.</p>
        </div>

        @guest
            <div class="panel">
                <div class="empty-state">
                    <div class="icon"><i class="fa-solid fa-bag-shopping"></i></div>
                    <h4>Masuk untuk melihat keranjang</h4>
                    <p>Keranjang tersimpan di akun Anda agar bisa dilanjutkan kapan saja.</p>
                    <a href="{{ route('login') }}" class="btn btn-navy btn-sm me-1">Login</a>
                    <a href="{{ route('register') }}" class="btn btn-ghost btn-sm">Daftar</a>
                </div>
            </div>
        @elseif ($groups->isEmpty())
            <div class="panel">
                <div class="empty-state">
                    <div class="icon"><i class="fa-solid fa-basket-shopping"></i></div>
                    <h4>Keranjang Anda masih kosong</h4>
                    <p>Yuk, telusuri produk UMKM binaan Pertamina dan temukan favorit Anda.</p>
                    <a href="{{ route('products.index') }}" class="btn btn-brand btn-sm">Mulai Belanja</a>
                </div>
            </div>
        @else
            <div class="row g-3 g-lg-4 mt-1">
                <div class="col-lg-8">
                    @foreach ($groups as $storeId => $items)
                        @php $store = $items->first()->product->store; @endphp
                        <div class="panel mb-3">
                            <div class="panel-head">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ asset($store->logo ?: 'assets/img/products/p01.jpg') }}" alt="{{ $store->name }}"
                                         style="width:26px;height:26px;border-radius:6px;object-fit:cover;">
                                    <a href="{{ route('stores.show', $store) }}" class="panel-title">{{ $store->name }}</a>
                                    @if ($store->is_official)
                                        <span class="official-pill"><i class="fa-solid fa-circle-check"></i> Official</span>
                                    @endif
                                </div>
                                <span class="text-muted-sm"><i class="fa-solid fa-truck me-1" style="color:var(--blue-truck)"></i>{{ $store->location() }}</span>
                            </div>

                            <div class="panel-body py-1">
                                @foreach ($items as $item)
                                    <div class="cart-row">
                                        <a href="{{ route('products.show', $item->product) }}">
                                            <img src="{{ asset($item->product->images->first()->path ?? 'assets/img/products/p01.jpg') }}"
                                                 alt="{{ $item->product->name }}" class="cart-thumb">
                                        </a>
                                        <div class="flex-grow-1 min-w-0">
                                            <a href="{{ route('products.show', $item->product) }}" class="d-block fw-semibold mb-1"
                                               style="font-size:13px;line-height:1.4;">{{ $item->product->name }}</a>
                                            <div class="product-price">
                                                <span class="price-now" style="font-size:14px;">{{ $item->product->priceLabel() }}</span>
                                                @if ($item->product->hasDiscount())
                                                    <span class="price-old">{{ rupiah($item->product->price) }}</span>
                                                @endif
                                            </div>
                                            <div class="text-muted-sm mt-1">Stok tersisa {{ $item->product->stock }}</div>
                                        </div>

                                        <div class="d-flex flex-column align-items-end justify-content-between gap-2">
                                            <form method="POST" action="{{ route('cart.update', $item) }}" class="d-flex align-items-center gap-1">
                                                @csrf
                                                @method('PATCH')
                                                <div class="qty" data-qty>
                                                    <button type="button" data-qty-dec aria-label="Kurangi">−</button>
                                                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ $item->product->stock }}" aria-label="Jumlah">
                                                    <button type="button" data-qty-inc aria-label="Tambah">+</button>
                                                </div>
                                                <button type="submit" class="btn btn-ghost btn-sm" aria-label="Perbarui jumlah">
                                                    <i class="fa-solid fa-rotate"></i>
                                                </button>
                                            </form>
                                            <div class="d-flex align-items-center gap-2">
                                                <strong style="font-size:13px;">{{ rupiah($item->lineTotal()) }}</strong>
                                                <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-link p-0 text-danger" style="font-size:11px;" aria-label="Hapus produk">
                                                        <i class="fa-regular fa-trash-can"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    {{-- Mockup metode pembayaran --}}
                    <div class="panel mb-3">
                        <div class="panel-head">
                            <h2 class="panel-title"><i class="fa-solid fa-credit-card me-2" style="color:var(--gold)"></i>Metode Pembayaran</h2>
                            <span class="text-muted-sm">Virtual Account</span>
                        </div>
                        <div class="panel-body">
                            <div class="row g-2">
                                @foreach ($channels as $key => $channel)
                                    <div class="col-md-3 col-6">
                                        <div class="check-card h-100">
                                            <span class="logo-box" style="background:{{ $channel['color'] }}">{{ $channel['label'] }}</span>
                                            <div>
                                                <strong>{{ $channel['hint'] }}</strong>
                                                <small>Nomor VA otomatis</small>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <p class="text-muted-sm mb-0 mt-2">Pilih metode pembayaran pada halaman checkout. Nomor Virtual Account akan dibuat otomatis.</p>
                        </div>
                    </div>

                    {{-- Mockup kurir --}}
                    <div class="panel">
                        <div class="panel-head">
                            <h2 class="panel-title"><i class="fa-solid fa-truck-fast me-2" style="color:var(--blue-truck)"></i>Kurir Pengiriman</h2>
                            <span class="text-muted-sm">Tarif simulasi</span>
                        </div>
                        <div class="panel-body">
                            <div class="row g-2">
                                @foreach ($couriers as $key => $courier)
                                    <div class="col-md-3 col-6">
                                        <div class="check-card h-100">
                                            <span class="logo-box" style="background:{{ $courier['color'] }}">{{ $courier['label'] }}</span>
                                            <div>
                                                <strong>{{ $courier['service'] }}</strong>
                                                <small>{{ rupiah($courier['cost']) }} · {{ $courier['etd'] }}</small>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="cart-summary">
                        <h2 class="panel-title mb-3">Ringkasan Belanja</h2>
                        <div class="summary-line">
                            <span>Total harga ({{ $cart->count() }} barang)</span>
                            <strong>{{ rupiah($subtotal) }}</strong>
                        </div>
                        <div class="summary-line">
                            <span>Ongkos kirim</span>
                            <span class="text-muted-sm">Dihitung saat checkout</span>
                        </div>
                        <div class="summary-total">
                            <span>Subtotal</span>
                            <span>{{ rupiah($subtotal) }}</span>
                        </div>
                        <a href="{{ route('checkout.index') }}" class="btn btn-brand w-100 mt-3">
                            Lanjut ke Checkout <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                        <a href="{{ route('products.index') }}" class="btn btn-ghost w-100 mt-2">Lanjut Belanja</a>

                        <div class="mt-3 pt-3" style="border-top:1px dashed var(--line);">
                            <div class="text-muted-sm mb-1"><i class="fa-solid fa-shield-halved me-1" style="color:var(--gold)"></i> Pembayaran melalui Virtual Account bank</div>
                            <div class="text-muted-sm"><i class="fa-solid fa-box me-1" style="color:var(--gold)"></i> Dikemas dan dikirim oleh masing-masing toko</div>
                        </div>
                    </div>
                </div>
            </div>
        @endguest
    </div>
@endsection
