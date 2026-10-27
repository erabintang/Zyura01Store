@extends('layouts.panel')

@section('title', 'Detail Pesanan '.$order->order_number.' | Toko SMEXPO')
@section('panel_title', 'Detail Pesanan')
@section('panel_sidebar')
    @include('partials.seller-sidebar')
@endsection

@section('panel_content')
    @php
        $nextLabel = match ($order->status) {
            \App\Models\Order::WAITING_CONFIRMATION => 'Konfirmasi & Kemas',
            \App\Models\Order::PACKING => 'Kirim Sekarang',
            default => null,
        };
    @endphp

    <div class="panel mb-3">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-receipt me-2 text-warning"></i>{{ $order->order_number }}</h2>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-{{ \App\Models\Order::COLORS[$order->status] ?? 'secondary' }}">{{ \App\Models\Order::LABELS[$order->status] ?? $order->status }}</span>
                @if ($nextLabel)
                    <form method="POST" action="{{ route('seller.orders.advance', $order) }}">
                        @csrf
                        <button class="btn btn-sm btn-brand">{{ $nextLabel }}</button>
                    </form>
                @endif
            </div>
        </div>
        <div class="panel-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <h3 class="panel-title mb-2" style="font-size:13px;">Pembeli</h3>
                    <p class="mb-1" style="font-size:13px;">{{ $order->user?->name ?? '-' }}</p>
                    <p class="text-muted-sm mb-0" style="font-size:12px;">{{ $order->user?->email ?? '-' }}</p>
                </div>
                <div class="col-md-6">
                    <h3 class="panel-title mb-2" style="font-size:13px;">Pembayaran</h3>
                    <p class="mb-0" style="font-size:13px;">{{ $order->payment_method ? strtoupper($order->payment_method).' '.($order->payment_channel ?? '') : '—' }}</p>
                    @if ($order->va_number)<p class="text-muted-sm mb-0" style="font-size:12px;">VA: {{ $order->va_number }}</p>@endif
                    @if ($order->notes)<p class="text-muted-sm mb-0" style="font-size:12px;">Catatan: {{ $order->notes }}</p>@endif
                </div>
                <div class="col-12"><hr class="my-1"></div>
                <div class="col-md-7">
                    <h3 class="panel-title mb-2" style="font-size:13px;">Item</h3>
                    @foreach ($order->items as $item)
                        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:13px;">
                            <span>{{ $item->product_name }} × {{ $item->quantity }}</span>
                            <span>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="col-md-5">
                    <h3 class="panel-title mb-2" style="font-size:13px;">Ringkasan</h3>
                    <div class="d-flex justify-content-between mb-1" style="font-size:13px;"><span class="text-muted">Subtotal</span><span>Rp{{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
                    <div class="d-flex justify-content-between mb-1" style="font-size:13px;"><span class="text-muted">Ongkir</span><span>Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</span></div>
                    <div class="d-flex justify-content-between mb-2" style="font-size:13px;"><span class="text-muted">Diskon</span><span>Rp{{ number_format($order->discount, 0, ',', '.') }}</span></div>
                    <div class="d-flex justify-content-between fw-bold" style="font-size:14px;"><span>Total</span><span>Rp{{ number_format($order->total, 0, ',', '.') }}</span></div>
                </div>
                <div class="col-12">
                    <h3 class="panel-title mb-2" style="font-size:13px;">Alamat Kirim</h3>
                    @php $addr = $order->shipping_address; @endphp
                    <p class="text-muted-sm mb-0" style="font-size:12.5px;">
                        {{ $addr['name'] ?? '-' }} — {{ $addr['phone'] ?? '-' }}<br>
                        {{ $addr['address'] ?? '-' }}, {{ $addr['city'] ?? '-' }} {{ $addr['postal_code'] ?? '' }}, {{ $addr['province'] ?? '' }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title">Riwayat Status</h2>
        </div>
        <div class="panel-body">
            @forelse ($order->histories as $history)
                <div class="d-flex justify-content-between mb-2" style="font-size:12.5px;">
                    <span><strong>{{ \App\Models\Order::LABELS[$history->status] ?? $history->status }}</strong>
                        @if ($history->note)<span class="text-muted"> — {{ $history->note }}</span>@endif
                        <span class="text-muted">({{ $history->actor }})</span>
                    </span>
                    <span class="text-muted">{{ tanggal_id($history->created_at) }}</span>
                </div>
            @empty
                <p class="text-muted-sm mb-0">Belum ada riwayat.</p>
            @endforelse
        </div>
    </div>
@endsection
