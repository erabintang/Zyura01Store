@extends('layouts.account')

@section('title', 'Pesanan Saya | SMEXPO')
@section('account_title', 'Pesanan Saya')

@section('account_content')
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title">Pesanan Saya</h2>
            <span class="text-muted-sm">Total {{ $orders->total() }} pesanan</span>
        </div>

        <div class="px-3 pt-2">
            <div class="tabs">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('account.orders.index', $key === 'all' ? [] : ['status' => $key]) }}"
                       class="{{ $activeTab === $key ? 'active' : '' }}">
                        {{ $label }}
                        @if ($key !== 'all' && ($counts[$key] ?? 0) > 0)
                            <span class="text-muted-sm">({{ $counts[$key] }})</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>

        <div class="panel-body">
            @forelse ($orders as $order)
                <div class="order-card">
                    <div class="order-head">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="order-num">{{ $order->order_number }}</span>
                            <span class="order-date">{{ tanggal_id($order->created_at, true) }}</span>
                        </div>
                        <span class="badge bg-{{ $order->statusColor() }}">{{ $order->statusLabel() }}</span>
                    </div>

                    <div class="order-body">
                        <img src="{{ asset($order->items->first()->product_image ?? 'assets/img/products/p01.jpg') }}"
                             alt="{{ $order->items->first()->product_name ?? 'Produk' }}">
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <i class="fa-solid fa-store" style="font-size:10px;color:var(--gold)"></i>
                                <a href="{{ route('stores.show', $order->store) }}" class="text-muted-sm">{{ $order->store?->name }}</a>
                            </div>
                            <p class="order-prod">{{ $order->items->first()->product_name ?? '-' }}</p>
                            @if ($order->items->count() > 1)
                                <div class="order-meta">+ {{ $order->items->count() - 1 }} produk lainnya</div>
                            @endif
                            <div class="order-meta mt-1">
                                {{ $order->items->sum('quantity') }} barang · {{ $order->courier }} {{ $order->courier_service }}
                            </div>
                        </div>
                        <div class="text-end ms-auto">
                            <div class="order-meta">Total bayar</div>
                            <strong style="font-size:15px;color:var(--navy);">{{ rupiah($order->total) }}</strong>
                        </div>
                    </div>

                    <div class="order-foot">
                        <div class="text-muted-sm">
                            @if ($order->status === \App\Models\Order::PENDING_PAYMENT && $order->va_number)
                                <i class="fa-solid fa-building-columns me-1"></i> VA {{ $order->payment_method }}: <strong>{{ $order->va_number }}</strong>
                            @elseif ($order->status === \App\Models\Order::SHIPPED)
                                <i class="fa-solid fa-truck me-1" style="color:var(--blue-truck)"></i> Paket sedang dikirim via {{ $order->courier }}
                            @elseif ($order->status === \App\Models\Order::CANCELLED)
                                <span class="text-danger"><i class="fa-solid fa-circle-xmark me-1"></i>{{ $order->cancel_reason }}</span>
                            @else
                                Status pesanan: <strong>{{ $order->statusLabel() }}</strong>
                            @endif
                        </div>
                        <div class="d-flex gap-1 flex-wrap">
                            <a href="{{ route('account.orders.show', $order) }}" class="btn btn-ghost btn-sm">Detail</a>
                            @if ($order->status === \App\Models\Order::PENDING_PAYMENT)
                                <a href="{{ route('account.orders.show', $order) }}" class="btn btn-brand btn-sm">Bayar Sekarang</a>
                            @elseif ($order->status === \App\Models\Order::SHIPPED)
                                <form method="POST" action="{{ route('account.orders.complete', $order) }}">
                                    @csrf
                                    <button class="btn btn-brand btn-sm" type="submit">Pesanan Diterima</button>
                                </form>
                            @elseif ($order->status === \App\Models\Order::COMPLETED)
                                <a href="{{ route('account.orders.show', $order) }}#ulasan" class="btn btn-outline-navy btn-sm">Beri Ulasan</a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty-state">
                    <div class="icon"><i class="fa-solid fa-receipt"></i></div>
                    <h4>Belum ada pesanan</h4>
                    <p>Pesanan dengan status ini belum tersedia.</p>
                    <a href="{{ route('products.index') }}" class="btn btn-brand btn-sm">Mulai Belanja</a>
                </div>
            @endforelse

            @if ($orders->hasPages())
                <div class="mt-3">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
@endsection
