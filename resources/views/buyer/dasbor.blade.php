@extends('layouts.panel')

@section('title', 'Dasbor Pembeli')
@section('heading', 'Dasbor Pembeli')

@section('content')
    <div class="stats mb-2">
        <x-stat label="Total pesanan" :value="$stats['pesanan']" icon="fa-receipt" />
        <x-stat label="Sedang diproses" :value="$stats['diproses']" icon="fa-truck-fast" />
        <x-stat label="Selesai" :value="$stats['selesai']" icon="fa-circle-check" />
        <x-stat label="Wishlist" :value="$stats['wishlist']" icon="fa-heart" />
    </div>

    @if ($menungguBayar > 0)
        <div class="flash flash--warning" data-auto-dismiss>
            <i class="fa-solid fa-hourglass-half"></i>
            <div>
                <strong>{{ $menungguBayar }} pesanan menunggu pembayaran.</strong>
                Total tagihan belum dibayar: <strong>{{ rupiah($totalTagihan) }}</strong>.
                Selesaikan konfirmasi agar pesanan segera diproses.
                <a href="{{ route('buyer.orders.index', ['status' => 'pending_payment']) }}" class="btn btn--xs btn--cocoa mt-1">Lihat pesanan</a>
            </div>
        </div>
    @endif

    <div class="analytics-grid mb-2">
        <div class="card analytics-card">
            <div class="card__head">
                <h2><i class="fa-solid fa-chart-pie" style="color:var(--brand);margin-right:6px;"></i>Status pesanan saya</h2>
            </div>
            <div class="card__body">
                <x-donut-chart :data="$statusDonut" :center-value="number_format($stats['pesanan'], 0, ',', '.')" center-label="pesanan" />
            </div>
        </div>

        <div class="card analytics-card">
            <div class="card__head">
                <h2><i class="fa-solid fa-chart-column" style="color:var(--brand);margin-right:6px;"></i>Belanja 7 hari terakhir</h2>
                <span class="badge badge--brand">{{ rupiah($totalBelanjaHarian) }}</span>
            </div>
            <div class="card__body">
                <x-bar-chart :data="$belanjaHarian" format="rupiah" empty-text="Belum ada belanja dalam 7 hari terakhir." />
            </div>
        </div>
    </div>

    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>Pesanan terakhir</h2>
                    <a href="{{ route('buyer.orders.index') }}" class="btn btn--xs btn--outline">Semua pesanan</a>
                </div>
                <div class="card__body">
                    @forelse ($orders as $order)
                        <div class="list-item mb-1">
                            <div class="grow">
                                <a class="strong small" href="{{ route('buyer.orders.show', $order->order_number) }}">#{{ $order->order_number }}</a>
                                <div class="tiny muted">
                                    {{ tanggal_id($order->created_at) }} · {{ $order->items->sum('quantity') }} barang
                                    · {{ $order->bakulUser?->bakulProfile?->store_name }}
                                </div>
                            </div>
                            <div class="right">
                                <strong class="small">{{ rupiah($order->total) }}</strong>
                                <div><x-badge :label="$order->statusLabel()" :tone="$order->statusColor()" /></div>
                            </div>
                        </div>
                    @empty
                        <x-empty title="Belum ada pesanan" text="Yuk mulai belanja produk UMKM Brebes." icon="fa-receipt" :action="route('catalog.index')" action-label="Belanja sekarang" />
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card__head">
                    <h2>Rekomendasi untuk kamu</h2>
                    <a href="{{ route('catalog.index') }}" class="btn btn--xs btn--outline">Katalog</a>
                </div>
                <div class="card__body">
                    <div class="product-grid">
                        @foreach ($rekomendasi as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <aside>
            <div class="card">
                <div class="card__head"><h2 style="font-size:1rem;">Notifikasi</h2><a href="{{ route('buyer.notifications.index') }}" class="tiny">Semua</a></div>
                <div class="card__body">
                    @forelse ($notifications as $notification)
                        <div class="list-item mb-1">
                            <i class="fa-solid {{ $notification->iconClass() }}" style="color:var(--brand)"></i>
                            <div class="grow">
                                <div class="small strong">{{ $notification->title }}</div>
                                <div class="tiny muted">{{ Str::limit($notification->body, 70) }}</div>
                            </div>
                            @unless ($notification->is_read)
                                <span class="badge badge--brand">Baru</span>
                            @endunless
                        </div>
                    @empty
                        <p class="small muted mb-0">Belum ada notifikasi.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
@endsection
