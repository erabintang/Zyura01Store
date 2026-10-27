@extends('layouts.panel')

@section('title', 'Dashboard Toko | SMEXPO')
@section('panel_title', 'Dashboard Toko')
@section('panel_sidebar')
    @include('partials.seller-sidebar')
@endsection

@section('panel_content')
    <div class="panel mb-3">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-gauge-high me-2 text-warning"></i>Statistik Penjualan — {{ $store->name }}</h2>
            <a href="{{ route('seller.products.create') }}" class="btn btn-sm btn-brand"><i class="fa-solid fa-plus me-1"></i>Tambah Produk</a>
        </div>
        <div class="panel-body">
            <div class="row g-2">
                @php
                    $cards = [
                        ['label' => 'Total Pendapatan', 'value' => 'Rp'.number_format($revenue, 0, ',', '.'), 'icon' => 'fa-sack-dollar', 'color' => '#16a34a'],
                        ['label' => 'Pendapatan Bulan Ini', 'value' => 'Rp'.number_format($revenueThisMonth, 0, ',', '.'), 'icon' => 'fa-calendar-day', 'color' => '#2563eb'],
                        ['label' => 'Pesanan', 'value' => number_format($totalOrders).' ('.$pendingOrders.' menunggu)', 'icon' => 'fa-receipt', 'color' => '#d97706'],
                        ['label' => 'Produk Terjual', 'value' => number_format($itemsSold), 'icon' => 'fa-bag-shopping', 'color' => '#7c3aed'],
                        ['label' => 'Produk Aktif', 'value' => $activeProducts.' / '.number_format($totalProducts), 'icon' => 'fa-box-open', 'color' => '#0891b2'],
                        ['label' => 'Rating Toko', 'value' => number_format((float) $store->rating, 1).' ★', 'icon' => 'fa-star', 'color' => '#db2777'],
                    ];
                @endphp
                @foreach ($cards as $card)
                    <div class="col-md-4 col-6">
                        <div class="stat-card">
                            <span class="stat-icon" style="background:{{ $card['color'] }}1a;color:{{ $card['color'] }};">
                                <i class="fa-solid {{ $card['icon'] }}"></i>
                            </span>
                            <div class="min-w-0">
                                <span class="stat-value">{{ $card['value'] }}</span>
                                <span class="stat-label">{{ $card['label'] }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="panel h-100">
                <div class="panel-head">
                    <h2 class="panel-title">Pendapatan 12 Bulan</h2>
                </div>
                <div class="panel-body">
                    <div class="chart-bars">
                        @foreach ($chart as $bar)
                            <div class="chart-col" title="Rp{{ number_format($bar['value'], 0, ',', '.') }}">
                                <div class="chart-track">
                                    <div class="chart-fill" style="height: {{ $bar['value'] > 0 ? max(4, round($bar['value'] / $chartMax * 100)) : 0 }}%;"></div>
                                </div>
                                <span class="chart-label">{{ $bar['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="panel h-100">
                <div class="panel-head">
                    <h2 class="panel-title">Pesanan per Status</h2>
                </div>
                <div class="panel-body">
                    @php $statusTotal = max(1, $statusCounts->sum()); @endphp
                    <div class="status-bars">
                        @foreach (config('smexpo.order_tabs') as $key => $label)
                            @if ($key === 'all') @continue @endif
                            @php $count = (int) ($statusCounts[$key] ?? 0); @endphp
                            <div class="status-row">
                                <span class="status-name">{{ $label }}</span>
                                <div class="status-track">
                                    <div class="status-fill" style="width: {{ round($count / $statusTotal * 100) }}%;"></div>
                                </div>
                                <span class="status-count">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-0">
        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="panel-head">
                    <h2 class="panel-title">Produk Terlaris</h2>
                    <a href="{{ route('seller.products.index') }}" class="link-all">Kelola <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="panel-body">
                    @forelse ($topProducts as $product)
                        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:13px;">
                            <span class="text-truncate" style="max-width:60%;">{{ $product->name }}</span>
                            <span class="text-muted">{{ $product->sold_count }} terjual · Rp{{ number_format($product->price, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-muted-sm mb-0">Belum ada produk. <a href="{{ route('seller.products.create') }}" class="link-all">Tambah produk pertama Anda.</a></p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="panel-head">
                    <h2 class="panel-title">Pesanan Terbaru</h2>
                    <a href="{{ route('seller.orders.index') }}" class="link-all">Lihat Semua <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="panel-body">
                    @forelse ($recentOrders as $order)
                        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:13px;">
                            <a href="{{ route('seller.orders.show', $order) }}" class="link-all">{{ $order->order_number }}</a>
                            <span class="text-muted">{{ $order->user?->name ?? '-' }} · Rp{{ number_format($order->total, 0, ',', '.') }}</span>
                            <span class="badge bg-{{ \App\Models\Order::COLORS[$order->status] ?? 'secondary' }}">{{ \App\Models\Order::LABELS[$order->status] ?? $order->status }}</span>
                        </div>
                    @empty
                        <p class="text-muted-sm mb-0">Belum ada pesanan masuk.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
