@extends('layouts.panel')

@section('title', 'Dasbor Mitra')
@section('heading', 'Dasbor ' . $umkm->business_name)

@section('content')
    <div class="stats mb-2">
        <x-stat label="Produk aktif" :value="$stats['produk']" icon="fa-box-open" />
        <x-stat label="Bakul aktif" :value="$stats['bakul_aktif']" icon="fa-handshake" hint="{{ $stats['menunggu'] }} permohonan menunggu" />
        <x-stat label="Pesanan" :value="$stats['pesanan']" icon="fa-receipt" />
        <x-stat label="Omzet" :value="rupiah($stats['omzet'])" icon="fa-chart-line" hint="Piutang {{ rupiah($stats['piutang']) }}" />
    </div>

    <div class="analytics-grid mb-2">
        <div class="card analytics-card">
            <div class="card__head">
                <h2><i class="fa-solid fa-chart-pie" style="color:var(--brand);margin-right:6px;"></i>Status pesanan</h2>
                <span class="tiny muted">Toko ini</span>
            </div>
            <div class="card__body">
                <x-donut-chart :data="$statusDonut" :center-value="number_format($stats['pesanan'], 0, ',', '.')" center-label="pesanan" />
            </div>
        </div>

        <div class="card analytics-card">
            <div class="card__head">
                <h2><i class="fa-solid fa-chart-column" style="color:var(--brand);margin-right:6px;"></i>Omzet 7 hari terakhir</h2>
                <span class="badge badge--brand">{{ rupiah($totalOmzetHarian) }}</span>
            </div>
            <div class="card__body">
                <x-bar-chart :data="$omzetHarian" format="rupiah" empty-text="Belum ada omzet dalam 7 hari terakhir." />
            </div>
        </div>
    </div>

    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>Permohonan kemitraan</h2>
                    <a href="{{ route('mitra.partnerships.index', ['status' => 'pending']) }}" class="btn btn--xs btn--outline">Semua</a>
                </div>
                <div class="card__body">
                    @forelse ($permohonan as $partnership)
                        <div class="list-item mb-1">
                            <span class="avatar">{{ initials($partnership->bakulUser?->name) }}</span>
                            <div class="grow">
                                <div class="small strong">{{ $partnership->bakulUser?->bakulProfile?->store_name ?? $partnership->bakulUser?->name }}</div>
                                <div class="tiny muted">{{ $partnership->bakulUser?->email }} · {{ tanggal_id($partnership->created_at) }}</div>
                            </div>
                            <div class="row" style="gap:4px;">
                                <form method="POST" action="{{ route('mitra.partnerships.approve', $partnership->id) }}" data-async>
                                    @csrf
                                    <button class="btn btn--xs btn--success" type="submit">Setujui</button>
                                </form>
                                <a href="{{ route('mitra.partnerships.show', $partnership->id) }}" class="btn btn--xs btn--outline">Detail</a>
                            </div>
                        </div>
                    @empty
                        <p class="small muted mb-0">Tidak ada permohonan baru.</p>
                    @endforelse
                </div>
            </div>

            <div class="card mb-2">
                <div class="card__head"><h2>Pesanan terbaru</h2><a href="{{ route('mitra.orders.index') }}" class="btn btn--xs btn--outline">Semua</a></div>
                <div class="card__body">
                    @forelse ($pesananTerbaru as $order)
                        <div class="list-item mb-1">
                            <div class="grow">
                                <a class="small strong" href="{{ route('mitra.orders.show', $order->order_number) }}">#{{ $order->order_number }}</a>
                                <div class="tiny muted">{{ $order->bakulUser?->bakulProfile?->store_name }} · {{ tanggal_id($order->created_at) }}</div>
                            </div>
                            <strong class="small">{{ rupiah($order->total) }}</strong>
                            <x-badge :label="$order->statusLabel()" :tone="$order->statusColor()" />
                        </div>
                    @empty
                        <p class="small muted mb-0">Belum ada pesanan.</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Distribusi terakhir</h2><a href="{{ route('mitra.distributions.index') }}" class="btn btn--xs btn--outline">Semua</a></div>
                <div class="card__body">
                    @forelse ($distribusiTerakhir as $distribution)
                        <div class="list-item mb-1">
                            <div class="grow">
                                <div class="small strong">{{ $distribution->product?->name }}</div>
                                <div class="tiny muted">Ke {{ $distribution->partnership?->bakulUser?->bakulProfile?->store_name }} · {{ $distribution->quantity }} pcs</div>
                            </div>
                            <span class="tiny muted">{{ tanggal_id($distribution->created_at) }}</span>
                        </div>
                    @empty
                        <p class="small muted mb-0">Belum ada distribusi.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <aside>
            <div class="card">
                <div class="card__head"><h2 style="font-size:1rem;">Stok sumber rendah</h2><a href="{{ route('mitra.products.index', ['stok' => 'rendah']) }}" class="tiny">Lihat</a></div>
                <div class="card__body">
                    @forelse ($stokRendah as $product)
                        <div class="list-item mb-1">
                            <img class="thumb" src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy">
                            <div class="grow">
                                <div class="small strong truncate">{{ $product->name }}</div>
                                <div class="tiny muted">Sisa {{ $product->stock_mitra }} unit</div>
                            </div>
                            <a href="{{ route('mitra.products.edit', $product->slug) }}" class="btn btn--xs btn--outline">Atur</a>
                        </div>
                    @empty
                        <p class="small muted mb-0">Semua stok aman.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
@endsection
