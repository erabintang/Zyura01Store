@extends('layouts.app')

@section('title', 'Checkout | SMEXPO')

@section('content')
    <div class="container">
        <nav class="crumbs" aria-label="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <i class="fa-solid fa-chevron-right"></i>
            <a href="{{ route('cart.index') }}">Keranjang</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Checkout</span>
        </nav>

        <div class="page-head">
            <h1 class="page-title">Checkout</h1>
            <p class="page-desc">Lengkapi alamat, kurir, dan metode pembayaran pesanan Anda.</p>
        </div>

        <div class="step-line">
            <div class="step"><span class="n">1</span><span class="lbl">Keranjang</span></div>
            <div class="line"></div>
            <div class="step active"><span class="n">2</span><span class="lbl">Pengiriman &amp; Pembayaran</span></div>
            <div class="line"></div>
            <div class="step"><span class="n">3</span><span class="lbl">Selesai</span></div>
        </div>

        <form method="POST" action="{{ route('checkout.store') }}" id="checkout-form">
            @csrf
            <div class="row g-3 g-lg-4">
                <div class="col-lg-7">
                    {{-- Alamat --}}
                    <div class="panel mb-3">
                        <div class="panel-head">
                            <h2 class="panel-title"><i class="fa-solid fa-location-dot me-2" style="color:var(--gold)"></i>Alamat Pengiriman</h2>
                            <a href="{{ route('account.addresses.index') }}" class="link-all" target="_blank">Kelola Alamat</a>
                        </div>
                        <div class="panel-body">
                            @if ($addresses->isEmpty())
                                <div class="alert alert-warning mb-0">
                                    Anda belum memiliki alamat pengiriman.
                                    <a href="{{ route('account.addresses.index') }}" class="fw-bold">Tambahkan alamat terlebih dahulu</a>.
                                </div>
                            @else
                                <div class="check-group">
                                    @foreach ($addresses as $address)
                                        <label class="check-card align-items-start">
                                            <input type="radio" name="address_id" value="{{ $address->id }}"
                                                   @checked(old('address_id', $addresses->first()->id) == $address->id) required>
                                            <div class="flex-grow-1">
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <strong>{{ $address->label }}</strong>
                                                    <span class="text-muted-sm">| {{ $address->recipient_name }}</span>
                                                    @if ($address->is_primary)
                                                        <span class="badge bg-warning text-dark">Utama</span>
                                                    @endif
                                                </div>
                                                <div class="text-muted-sm mt-1">{{ $address->phone }}</div>
                                                <div class="text-muted-sm">{{ $address->fullAddress() }}</div>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                                @error('address_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            @endif
                        </div>
                    </div>

                    {{-- Produk --}}
                    <div class="panel mb-3">
                        <div class="panel-head">
                            <h2 class="panel-title"><i class="fa-solid fa-box me-2" style="color:var(--gold)"></i>Produk Dipesan</h2>
                            <span class="text-muted-sm">{{ $cart->count() }} barang dari {{ $groups->count() }} toko</span>
                        </div>
                        <div class="panel-body">
                            @foreach ($groups as $storeId => $items)
                                <div class="mb-2">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <i class="fa-solid fa-store" style="font-size:11px;color:var(--gold)"></i>
                                        <strong style="font-size:12px;">{{ $items->first()->product->store->name }}</strong>
                                        <span class="text-muted-sm">· {{ $items->first()->product->store->location() }}</span>
                                    </div>
                                    @foreach ($items as $item)
                                        <div class="d-flex gap-2 align-items-center mb-2">
                                            <img src="{{ asset($item->product->images->first()->path ?? 'assets/img/products/p01.jpg') }}"
                                                 alt="{{ $item->product->name }}" style="width:48px;height:48px;border-radius:8px;object-fit:cover;border:1px solid var(--line);">
                                            <div class="flex-grow-1 min-w-0">
                                                <div class="text-truncate" style="font-size:12px;font-weight:600;">{{ $item->product->name }}</div>
                                                <div class="text-muted-sm">{{ $item->quantity }} x {{ $item->product->priceLabel() }}</div>
                                            </div>
                                            <strong style="font-size:12px;">{{ rupiah($item->lineTotal()) }}</strong>
                                        </div>
                                    @endforeach
                                </div>
                                @if (! $loop->last)<div class="divider"></div>@endif
                            @endforeach
                        </div>
                    </div>

                    {{-- Kurir --}}
                    <div class="panel mb-3">
                        <div class="panel-head">
                            <h2 class="panel-title"><i class="fa-solid fa-truck-fast me-2" style="color:var(--blue-truck)"></i>Kurir Pengiriman</h2>
                        </div>
                        <div class="panel-body">
                            <div class="check-group">
                                @foreach ($couriers as $key => $courier)
                                    <label class="check-card">
                                        <input type="radio" name="courier" value="{{ $key }}"
                                               data-cost="{{ $courier['cost'] }}"
                                               @checked(old('courier', 'gojek') === $key) required>
                                        <span class="logo-box" style="background:{{ $courier['color'] }}">{{ $courier['label'] }}</span>
                                        <div class="flex-grow-1">
                                            <strong>{{ $courier['label'] }} — {{ $courier['service'] }}</strong>
                                            <small>Estimasi {{ $courier['etd'] }} · {{ rupiah($courier['cost']) }} per toko</small>
                                        </div>
                                        <strong style="font-size:12px;">{{ rupiah($courier['cost'] * $groups->count()) }}</strong>
                                    </label>
                                @endforeach
                            </div>
                            @error('courier')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    {{-- Pembayaran --}}
                    <div class="panel mb-3">
                        <div class="panel-head">
                            <h2 class="panel-title"><i class="fa-solid fa-credit-card me-2" style="color:var(--gold)"></i>Metode Pembayaran</h2>
                            <span class="text-muted-sm">Virtual Account</span>
                        </div>
                        <div class="panel-body">
                            <div class="check-group">
                                @foreach ($paymentChannels as $key => $channel)
                                    <label class="check-card">
                                        <input type="radio" name="payment_method" value="{{ $key }}"
                                               @checked(old('payment_method', 'BRIVA') === $key) required>
                                        <span class="logo-box" style="background:{{ $channel['color'] }}">{{ $channel['label'] }}</span>
                                        <div class="flex-grow-1">
                                            <strong>{{ $channel['hint'] }}</strong>
                                            <small>Nomor Virtual Account otomatis setelah pesanan dibuat</small>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            @error('payment_method')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    {{-- Catatan --}}
                    <div class="panel">
                        <div class="panel-head">
                            <h2 class="panel-title"><i class="fa-regular fa-note-sticky me-2" style="color:var(--gold)"></i>Catatan untuk Penjual</h2>
                        </div>
                        <div class="panel-body">
                            <textarea name="notes" rows="2" class="form-control" maxlength="500"
                                      placeholder="Contoh: tolong bubble wrap tambahan, kirim setelah jam 15.00.">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Ringkasan --}}
                <div class="col-lg-5">
                    <div class="cart-summary">
                        <h2 class="panel-title mb-3">Ringkasan Pesanan</h2>
                        <div class="summary-line">
                            <span>Total harga ({{ $cart->count() }} barang)</span>
                            <strong>{{ rupiah($subtotal) }}</strong>
                        </div>
                        <div class="summary-line">
                            <span>Ongkos kirim ({{ $groups->count() }} toko)</span>
                            <strong id="shipping-value">{{ rupiah($shippingCost) }}</strong>
                        </div>
                        <div class="summary-line">
                            <span>Biaya layanan</span>
                            <span class="text-success">Gratis</span>
                        </div>
                        <div class="summary-total">
                            <span>Total bayar</span>
                            <span id="total-value">{{ rupiah($total) }}</span>
                        </div>

                        <div class="mt-3">
                            <label class="d-flex gap-2 align-items-start" style="font-size:11px;color:#6f7c8a;">
                                <input type="checkbox" class="form-check-input mt-0" checked required>
                                <span>Saya telah membaca dan menyetujui <a href="{{ route('pages.terms') }}" class="link-all" target="_blank">Syarat &amp; Ketentuan</a> SMEXPO.</span>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-brand w-100 mt-3" @disabled($addresses->isEmpty())>
                            Buat Pesanan <i class="fa-solid fa-arrow-right ms-1"></i>
                        </button>
                        <a href="{{ route('cart.index') }}" class="btn btn-ghost w-100 mt-2">Kembali ke Keranjang</a>

                        <div class="mt-3 pt-3" style="border-top:1px dashed var(--line);">
                            <div class="text-muted-sm mb-1"><i class="fa-solid fa-lock me-1" style="color:var(--gold)"></i> Pembayaran aman melalui Virtual Account</div>
                            <div class="text-muted-sm"><i class="fa-solid fa-circle-info me-1" style="color:var(--gold)"></i> Pesanan dipisah otomatis per toko</div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var storeCount = {{ $groups->count() }};
            var couriers = document.querySelectorAll('input[name="courier"]');
            var shipping = document.getElementById('shipping-value');
            var total = document.getElementById('total-value');
            var subtotal = {{ (float) $subtotal }};

            function format(value) {
                return 'Rp' + Math.round(value).toLocaleString('id-ID');
            }

            function sync() {
                var selected = document.querySelector('input[name="courier"]:checked');
                if (!selected) return;
                var cost = parseInt(selected.getAttribute('data-cost'), 10) * storeCount;
                shipping.textContent = format(cost);
                total.textContent = format(subtotal + cost);
            }

            couriers.forEach(function (input) { input.addEventListener('change', sync); });
            sync();
        })();
    </script>
@endpush
