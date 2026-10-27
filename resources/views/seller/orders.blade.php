@extends('layouts.panel')

@section('title', 'Pesanan Masuk | Toko SMEXPO')
@section('panel_title', 'Pesanan Masuk')
@section('panel_sidebar')
    @include('partials.seller-sidebar')
@endsection

@section('panel_content')
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-receipt me-2 text-warning"></i>Pesanan Toko {{ $store->name }}</h2>
        </div>
        <div class="panel-body">
            <ul class="nav nav-pills mb-3 flex-wrap gap-1">
                @foreach ($tabs as $key => $label)
                    <li class="nav-item">
                        <a class="nav-link py-1 px-2 {{ $activeTab === $key ? 'active' : '' }}"
                           href="{{ route('seller.orders.index', array_filter(['status' => $key !== 'all' ? $key : null])) }}">
                            {{ $label }} <span class="badge {{ $activeTab === $key ? 'bg-light text-dark' : 'bg-secondary' }}">{{ $key === 'all' ? $orders->total() : (int) ($counts[$key] ?? 0) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>No. Pesanan</th><th>Pembeli</th><th>Item</th><th>Total</th><th>Status</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            @php
                                $nextLabel = match ($order->status) {
                                    \App\Models\Order::WAITING_CONFIRMATION => 'Konfirmasi & Kemas',
                                    \App\Models\Order::PACKING => 'Kirim Sekarang',
                                    default => null,
                                };
                            @endphp
                            <tr>
                                <td><a href="{{ route('seller.orders.show', $order) }}" class="link-all">{{ $order->order_number }}</a></td>
                                <td style="font-size:12.5px;">{{ $order->user?->name ?? '-' }}</td>
                                <td>{{ $order->items->sum('quantity') }} item</td>
                                <td>Rp{{ number_format($order->total, 0, ',', '.') }}</td>
                                <td><span class="badge bg-{{ \App\Models\Order::COLORS[$order->status] ?? 'secondary' }}">{{ \App\Models\Order::LABELS[$order->status] ?? $order->status }}</span></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('seller.orders.show', $order) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                                    @if ($nextLabel)
                                        <form method="POST" action="{{ route('seller.orders.advance', $order) }}" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-brand">{{ $nextLabel }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pesanan pada tab ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $orders->links() }}</div>
        </div>
    </div>
@endsection
