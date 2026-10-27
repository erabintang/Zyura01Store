@extends('layouts.app')

@section('title', 'Pesanan Berhasil | SMEXPO')

@section('content')
    <div class="container">
        <div class="step-line mt-3">
            <div class="step"><span class="n"><i class="fa-solid fa-check"></i></span><span class="lbl">Keranjang</span></div>
            <div class="line"></div>
            <div class="step"><span class="n"><i class="fa-solid fa-check"></i></span><span class="lbl">Pengiriman &amp; Pembayaran</span></div>
            <div class="line"></div>
            <div class="step active"><span class="n">3</span><span class="lbl">Selesai</span></div>
        </div>

        <div class="row g-3 g-lg-4">
            <div class="col-lg-8">
                <div class="panel">
                    <div class="panel-body text-center py-4">
                        <div style="width:64px;height:64px;border-radius:50%;background:#e8f6ec;color:var(--success);display:grid;place-items:center;font-size:26px;margin:0 auto 12px;">
                            <i class="fa-solid fa-check"></i>
                        </div>
                        <h1 class="page-title mb-1">Pesanan Berhasil Dibuat</h1>
                        <p class="page-desc mb-3">Terima kasih! Selesaikan pembayaran untuk memproses pesanan Anda.</p>
                        <div class="d-inline-flex align-items-center gap-2 px-3 py-2" style="background:#f8f9fa;border-radius:8px;font-size:12px;">
                            Nomor Pesanan <strong style="color:var(--navy)">{{ $order->order_number }}</strong>
                            <span class="badge bg-{{ $order->statusColor() }}">{{ $order->statusLabel() }}</span>
                        </div>
                    </div>
                </div>

                <div class="panel mt-3">
                    <div class="panel-head">
                        <h2 class="panel-title"><i class="fa-solid fa-building-columns me-2" style="color:var(--gold)"></i>Instruksi Pembayaran</h2>
                        <span class="badge bg-warning text-dark">{{ $order->payment_method }}</span>
                    </div>
                    <div class="panel-body">
                        @include('partials.payment-panel', ['order' => $order])
                    </div>
                </div>

                <div class="panel mt-3">
                    <div class="panel-head">
                        <h2 class="panel-title">Produk yang Dipesan</h2>
                        <span class="text-muted-sm">{{ $order->items->sum('quantity') }} barang</span>
                    </div>
                    <div class="panel-body">
                        @foreach ($order->items as $item)
                            <div class="d-flex gap-2 align-items-center mb-2">
                                <img src="{{ asset($item->product_image ?: 'assets/img/products/p01.jpg') }}" alt="{{ $item->product_name }}"
                                     style="width:50px;height:50px;border-radius:8px;object-fit:cover;border:1px solid var(--line);">
                                <div class="flex-grow-1 min-w-0">
                                    <div class="text-truncate" style="font-size:12.5px;font-weight:600;">{{ $item->product_name }}</div>
                                    <div class="text-muted-sm">{{ $item->quantity }} x {{ rupiah($item->price) }}</div>
                                </div>
                                <strong style="font-size:12.5px;">{{ rupiah($item->subtotal) }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="cart-summary">
                    <h2 class="panel-title mb-3">Pengiriman</h2>
                    <div class="text-muted-sm mb-1">Penerima</div>
                    <div style="font-size:12.5px;font-weight:700;">{{ $order->shipping_address['recipient_name'] ?? '-' }}</div>
                    <div class="text-muted-sm">{{ $order->shipping_address['phone'] ?? '' }}</div>
                    <div class="text-muted-sm mt-1">
                        {{ $order->shipping_address['address'] ?? '' }},
                        {{ $order->shipping_address['district'] ?? '' }},
                        {{ $order->shipping_address['city'] ?? '' }},
                        {{ $order->shipping_address['province'] ?? '' }}
                        {{ $order->shipping_address['postal_code'] ?? '' }}
                    </div>

                    <div class="divider"></div>
                    <div class="summary-line"><span>Kurir</span><strong>{{ $order->courier }}</strong></div>
                    <div class="summary-line"><span>Layanan</span><strong>{{ $order->courier_service }}</strong></div>
                    <div class="summary-line"><span>Toko</span><strong>{{ $order->store?->name }}</strong></div>

                    <a href="{{ route('account.orders.show', $order) }}" class="btn btn-brand w-100 mt-3">Lihat Detail Pesanan</a>
                    <a href="{{ route('products.index') }}" class="btn btn-ghost w-100 mt-2">Lanjut Belanja</a>
                </div>
            </div>
        </div>
    </div>
@endsection
