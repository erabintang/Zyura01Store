@extends('layouts.app')

@section('title', 'Checkout — ZYURA01 Store')

@section('content')
    <div class="wrap page">
        <div class="stepper">
            <div class="step done"><i class="fa-solid fa-check"></i><span class="lbl">Keranjang</span></div>
            <div class="bar done"></div>
            <div class="step active"><i>2</i><span class="lbl">Pengiriman</span></div>
            <div class="bar"></div>
            <div class="step"><i>3</i><span class="lbl">Pembayaran</span></div>
        </div>

        <div class="section-head">
            <div>
                <h1 class="mb-1">Checkout</h1>
                <p class="mb-0">Toko: <strong>{{ $bakulStore }}</strong> · Mitra: {{ $mitraName }}</p>
            </div>
        </div>

        @if ($priceChanges->isNotEmpty())
            <div class="flash flash--warning mb-2">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <div>
                    <strong>Harga berubah sejak produk ditambahkan ke keranjang</strong>
                    <ul class="tiny mb-0">
                        @foreach ($priceChanges as $item)
                            <li>{{ $item->product?->name }}: {{ rupiah($item->price_at_add) }} → {{ rupiah($item->currentPrice()) }}</li>
                        @endforeach
                    </ul>
                    <p class="tiny mb-0">Periksa harga baru, lalu centang persetujuan harga baru di ringkasan tagihan.</p>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.store') }}" data-async
              data-subtotal="{{ (int) $subtotal }}" data-fee="{{ (int) $platformFee }}"
              data-fee-min="{{ (int) config('zyura.platform_fee.min', 500) }}"
              data-fee-max="{{ (int) config('zyura.platform_fee.max', 5000) }}"
              data-fee-threshold="{{ (int) config('zyura.platform_fee.threshold', 500000) }}">
            @csrf
            <div class="grid-side">
                <div>
                    <div class="card mb-2">
                        <div class="card__head">
                            <h2>Alamat pengiriman</h2>
                            <a href="{{ route('buyer.addresses.index') }}" class="btn btn--xs btn--outline" data-no-instant>Kelola alamat</a>
                        </div>
                        <div class="card__body">
                            @if ($addresses->isEmpty())
                                <x-empty title="Belum ada alamat" text="Tambahkan alamat pengiriman dulu sebelum checkout." icon="fa-location-dot" :action="route('buyer.addresses.index')" action-label="Tambah alamat" />
                            @else
                                <div class="stack-sm">
                                    @foreach ($addresses as $address)
                                        <label class="list-item" style="cursor:pointer;align-items:flex-start;">
                                            <input type="radio" name="address_id" value="{{ $address->id }}"
                                                   @checked($primaryAddr?->id === $address->id) style="margin-top:4px;accent-color:var(--brand);">
                                            <span class="grow">
                                                <span class="strong">{{ $address->label }} — {{ $address->recipient_name }}</span>
                                                <span class="tiny muted" style="display:block;">{{ $address->phone }}</span>
                                                <span class="small muted">{{ $address->fullAddress() }}</span>
                                            </span>
                                            @if ($address->is_primary)
                                                <x-badge label="Utama" tone="brand" />
                                            @endif
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="card mb-2">
                        <div class="card__head"><h2>Pengiriman</h2></div>
                        <div class="card__body">
                            <div class="grid grid-2">
                                @foreach ($couriers as $key => $courier)
                                    <label class="list-item" style="cursor:pointer;">
                                        <input type="radio" name="courier" value="{{ $key }}" data-courier
                                               data-cost="{{ $courier['cost'] }}" 
                                               data-is-pickup="{{ $key === 'pickup' ? '1' : '0' }}"
                                               @checked($loop->first) style="accent-color:var(--brand);">
                                        <span class="grow">
                                            <span class="strong">{{ $courier['label'] }}</span>
                                            <span class="tiny muted" style="display:block;">
                                                @if ($key === 'pickup')
                                                    Bayar cash di tempat, hanya upload bukti fee admin
                                                @else
                                                    Estimasi {{ $courier['etd'] }}
                                                @endif
                                            </span>
                                        </span>
                                        <span class="small strong">{{ $courier['cost'] > 0 ? rupiah($courier['cost']) : 'Gratis' }}</span>
                                        @if ($courier['free'] ?? false)
                                            <span class="tiny muted" style="display:block;">Gratis ongkir Sabtu/Minggu</span>
                                        @endif
                                    </label>
                                @endforeach
                            </div>

                            <div class="field mt-2 mb-0" data-pickup-notice hidden>
                                <div class="flash flash--info mb-0">
                                    <i class="fa-solid fa-info-circle"></i>
                                    <div>
                                        <strong>Ambil & Bayar di Tempat</strong>
                                        <p class="tiny mb-0">Anda akan datang ke alamat {{ $bakulStore ?? 'toko' }} dan membayar produk secara tunai. Setelah checkout, hanya perlu upload bukti pembayaran <strong>fee layanan admin</strong> saja.</p>
                                    </div>
                                </div>
                            </div>

                            <input type="hidden" name="pickup_mode" value="0" data-pickup-input>

                            <div class="field mt-2 mb-0">
                                <label for="notes">Catatan untuk toko (opsional)</label>
                                <textarea id="notes" name="notes" maxlength="500" placeholder="Contoh: keripik pedas level sedang, packing kado.">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card__head"><h2>Produk pesanan</h2><span class="tiny muted">{{ $cart->count() }} barang</span></div>
                        <div class="card__body">
                            @foreach ($cart->items as $item)
                                <div class="list-item mb-1">
                                    <img class="thumb" src="{{ $item->product?->imageUrl() }}" alt="{{ $item->product?->name }}" loading="lazy">
                                    <div class="grow">
                                        <div class="small strong">{{ $item->product?->name }}</div>
                                        <div class="tiny muted">
                                            {{ $item->quantity }} ×
                                            @if ($item->hasPriceChanged())
                                                <s>{{ rupiah($item->price_at_add) }}</s> <strong>{{ rupiah($item->currentPrice()) }}</strong>
                                            @else
                                                {{ rupiah($item->price_at_add) }}
                                            @endif
                                            · {{ $item->resellerProduct?->priceOption?->label ?? $item->priceOption?->label ?? 'Harga' }}
                                        </div>
                                    </div>
                                    <strong class="small">{{ rupiah($item->currentSubtotal()) }}</strong>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <aside class="card">
                    <div class="card__head"><h2 style="font-size:1rem;">Ringkasan tagihan</h2></div>
                    <div class="card__body">
                        <div class="money-row"><span>Subtotal produk</span><strong data-subtotal-display>{{ rupiah($subtotal) }}</strong></div>
                        <div class="money-row"><span>Ongkos kirim</span><strong data-shipping>{{ rupiah($couriers[array_key_first($couriers)]['cost']) }}</strong></div>
                        <div class="divider"></div>
                        <div class="money-row"><span>Total produk</span><strong data-product-total>{{ rupiah($subtotal + $couriers[array_key_first($couriers)]['cost']) }}</strong></div>
                        <div class="tiny muted mb-1" data-pickup-label hidden>⚠️ Dibayar cash di tempat</div>
                        
                        <div class="divider"></div>
                        <div class="money-row"><span>Biaya layanan admin</span><strong data-fee-display>{{ rupiah($platformFee) }}</strong></div>
                        <div class="tiny muted mb-2">Dibayar terpisah ke admin (Rp 500–Rp 5.000)</div>
                        
                        <div class="divider"></div>
                        <div class="money-row total">
                            <span>Total yang harus dibayar</span>
                            <span data-grand>{{ rupiah($subtotal + $platformFee + $couriers[array_key_first($couriers)]['cost']) }}</span>
                        </div>
                        <div class="tiny muted" data-split-notice hidden>Produk cash di tempat + Fee admin online</div>

                        @if ($priceChanges->isNotEmpty())
                            <label class="check mt-2">
                                <input type="checkbox" name="setuju_harga_baru" value="1" required>
                                <span class="tiny">Saya setuju dengan <strong>harga baru</strong> yang tertera di atas.</span>
                            </label>
                        @endif

                        <label class="check mt-2">
                            <input type="checkbox" name="setuju" value="1" required>
                            <span class="tiny">Saya setuju dengan <a href="{{ route('pages.terms') }}" style="color:var(--brand-700);text-decoration:underline;">syarat & ketentuan</a> dan memahami pembayaran diverifikasi manual oleh toko.</span>
                        </label>

                        <button class="btn btn--block mt-2" type="submit" @disabled($addresses->isEmpty())>
                            <i class="fa-solid fa-lock"></i> Buat pesanan
                        </button>

                        <p class="tiny muted mt-1 mb-0">
                            Pembayaran split: produk ke {{ $bakulStore ?? 'toko' }}, fee admin terpisah.
                        </p>
                    </div>
                </aside>
            </div>
        </form>
    </div>
@endsection
