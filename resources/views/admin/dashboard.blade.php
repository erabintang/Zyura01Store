@extends('layouts.panel')

@section('title', 'Dashboard Admin | SMEXPO')
@section('panel_title', 'Dashboard Admin')
@section('panel_sidebar')
    @include('partials.admin-sidebar')
@endsection

@section('panel_content')
    <div class="panel mb-3">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-gauge-high me-2 text-warning"></i>Ringkasan Platform</h2>
            <span class="text-muted-sm">Perbarui {{ \Illuminate\Support\Carbon::now()->translatedFormat('d M Y, H:i') }}</span>
        </div>
        <div class="panel-body">
            <div class="row g-2">
                @php
                    $cards = [
                        ['label' => 'Pendapatan (GMV)', 'value' => 'Rp'.number_format($gmv, 0, ',', '.'), 'icon' => 'fa-sack-dollar', 'color' => '#16a34a'],
                        ['label' => 'Total Pesanan', 'value' => number_format($totalOrders), 'icon' => 'fa-receipt', 'color' => '#2563eb'],
                        ['label' => 'Pengguna', 'value' => number_format($totalUsers), 'icon' => 'fa-users', 'color' => '#7c3aed'],
                        ['label' => 'Penjual', 'value' => number_format($totalSellers), 'icon' => 'fa-store', 'color' => '#d97706'],
                        ['label' => 'Toko', 'value' => number_format($totalStores).' ('.$pendingStores.' menunggu)', 'icon' => 'fa-shop', 'color' => '#0891b2'],
                        ['label' => 'Produk Aktif', 'value' => $activeProducts.' / '.number_format($totalProducts), 'icon' => 'fa-box-open', 'color' => '#db2777'],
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

    @if ($pendingStoreList->isNotEmpty())
        <div class="panel mt-3">
            <div class="panel-head">
                <h2 class="panel-title">Toko Menunggu Persetujuan</h2>
                <a href="{{ route('admin.stores.index', ['status' => 'pending']) }}" class="link-all">Lihat Semua <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr><th>Toko</th><th>Pemilik</th><th>Lokasi</th><th class="text-end">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($pendingStoreList as $pending)
                                <tr>
                                    <td><strong>{{ $pending->name }}</strong></td>
                                    <td>{{ $pending->user?->name ?? '-' }}</td>
                                    <td>{{ $pending->location() }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('admin.stores.status', $pending) }}" class="d-inline">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="active">
                                            <button class="btn btn-sm btn-success"><i class="fa-solid fa-check me-1"></i>Setujui</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <div class="panel mt-3">
        <div class="panel-head">
            <h2 class="panel-title">Pesanan Terbaru</h2>
            <a href="{{ route('admin.orders.index') }}" class="link-all">Lihat Semua <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="panel-body">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>No. Pesanan</th><th>Pembeli</th><th>Toko</th><th>Total</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($recentOrders as $order)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $order) }}" class="link-all">{{ $order->order_number }}</a></td>
                                <td>{{ $order->user?->name ?? '-' }}</td>
                                <td>{{ $order->store?->name ?? '-' }}</td>
                                <td>Rp{{ number_format($order->total, 0, ',', '.') }}</td>
                                <td><span class="badge bg-{{ \App\Models\Order::COLORS[$order->status] ?? 'secondary' }}">{{ \App\Models\Order::LABELS[$order->status] ?? $order->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pesanan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
