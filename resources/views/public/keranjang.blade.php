@extends('layouts.app')

@section('title', 'Keranjang — ZYURA01 Store')

@section('content')
    <div class="wrap page">
        <div class="section-head">
            <div>
                <h1 class="mb-1">Keranjang</h1>
                <p class="mb-0">{{ $cart->count() }} barang dari {{ $grouped->count() }} toko Bakul.</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="btn btn--sm btn--outline"><i class="fa-solid fa-plus"></i> Tambah produk</a>
        </div>

        @if ($cart->items->isEmpty())
            <x-empty title="Keranjang masih kosong" text="Yuk pilih camilan atau hampers dari UMKM Brebes." icon="fa-basket-shopping" :action="route('catalog.index')" action-label="Jelajahi katalog" />
        @else
            <div class="grid-side">
                <div>
                    @foreach ($grouped as $bakulId => $items)
                        @php($first = $items->first())
                        <div class="card mb-2">
                            <div class="card__head">
                                <div class="row">
                                    <span class="avatar">{{ initials($first->resellerProduct?->partnership?->bakulUser?->bakulProfile?->store_name) }}</span>
                                    <div>
                                        <strong>{{ $first->resellerProduct?->partnership?->bakulUser?->bakulProfile?->store_name }}</strong>
                                        <div class="tiny muted">Mitra: {{ $first->resellerProduct?->partnership?->umkmProfile?->business_name }}</div>
                                    </div>
                                </div>
                                <span class="badge badge--brand">{{ $items->count() }} item</span>
                            </div>
                            <div class="card__body">
                                @foreach ($items as $item)
                                    <div class="list-item mb-1">
                                        <img class="thumb" src="{{ $item->product?->imageUrl() }}" alt="{{ $item->product?->name }}" loading="lazy">
                                        <div class="grow">
                                            <a class="small strong" href="{{ route('catalog.show', $item->product?->slug) }}">{{ $item->product?->name }}</a>
                                            <div class="tiny muted">
                                                @if ($item->hasPriceChanged())
                                                    <s>{{ rupiah($item->price_at_add) }}</s> <strong>{{ rupiah($item->currentPrice()) }}</strong> · harga berubah
                                                @else
                                                    {{ rupiah($item->price_at_add) }}
                                                @endif
                                                · opsi {{ $item->resellerProduct?->priceOption?->label ?? $item->priceOption?->label ?? 'harga' }}
                                            </div>
                                            <div class="tiny muted">Stok toko: {{ $item->resellerProduct?->stock_available }}</div>
                                        </div>

                                        <form method="POST" action="{{ route('cart.update', $item->id) }}" data-async class="row" style="gap:6px;">
                                            @csrf
                                            @method('PATCH')
                                            <div class="row" data-qty style="gap:4px;">
                                                <button class="btn btn--xs btn--outline" type="button" data-qty-dec aria-label="Kurangi">−</button>
                                                <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ $item->resellerProduct?->stock_available ?? 99 }}"
                                                       style="width:58px;text-align:center;padding:5px;" aria-label="Jumlah {{ $item->product?->name }}">
                                                <button class="btn btn--xs btn--outline" type="button" data-qty-inc aria-label="Tambah">+</button>
                                            </div>
                                            <button class="btn btn--xs btn--cocoa" type="submit">Ubah</button>
                                        </form>

                                        <div class="right">
                                            <div class="strong">{{ rupiah($item->currentSubtotal()) }}</div>
                                            <form method="POST" action="{{ route('cart.destroy', $item->id) }}" data-async>
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn--xs btn--ghost" type="submit" aria-label="Hapus">Hapus</button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <aside class="card">
                    <div class="card__head"><h2 style="font-size:1rem;">Ringkasan</h2></div>
                    <div class="card__body">
                        <div class="money-row"><span>Subtotal produk</span><strong>{{ rupiah($cart->total()) }}</strong></div>
                        <div class="money-row"><span>Biaya layanan</span><strong>Dihitung saat checkout</strong></div>
                        <div class="money-row"><span>Ongkir</span><strong>Pilih saat checkout</strong></div>
                        <div class="money-row total"><span>Total produk</span><span>{{ rupiah($cart->total()) }}</span></div>

                        <a href="{{ route('checkout.index') }}" class="btn btn--block mt-2">
                            <i class="fa-solid fa-arrow-right"></i> Lanjut ke checkout
                        </a>
                        <p class="tiny muted mt-1 mb-0">
                            Satu pesanan hanya untuk satu toko Bakul dan satu Mitra UMKM. Jika keranjang berisi produk dari toko atau Mitra lain, selesaikan terpisah.
                        </p>
                    </div>
                </aside>
            </div>
        @endif
    </div>
@endsection
