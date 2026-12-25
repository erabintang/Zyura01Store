@extends('layouts.panel')

@section('title', 'Pesanan Saya')
@section('heading', 'Pesanan Saya')

@section('content')
    <div class="card mb-2">
        <div class="card__body">
            <div class="tabs mb-2">
                <a href="{{ route('buyer.orders.index') }}" class="{{ ! request('status') ? 'active' : '' }}">Semua</a>
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('buyer.orders.index', ['status' => $key]) }}" class="{{ request('status') === $key ? 'active' : '' }}">{{ $label }}</a>
                @endforeach
            </div>

            <x-filter-bar
                :action="route('buyer.orders.index')"
                search-placeholder="Nomor pesanan atau nama produk…"
                :fields="[
                    ['name' => 'status', 'label' => 'Status', 'options' => $tabs],
                    ['name' => 'dari', 'label' => 'Dari tanggal', 'type' => 'date'],
                    ['name' => 'sampai', 'label' => 'Sampai tanggal', 'type' => 'date'],
                ]"
            />
        </div>
    </div>

    @if ($orders->isEmpty())
        <x-empty title="Tidak ada pesanan" text="Coba ubah filter atau mulai belanja." icon="fa-receipt" :action="route('catalog.index')" action-label="Belanja" />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th>Toko</th>
                        <th>Status</th>
                        <th class="num">Total</th>
                        <th>Tanggal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td>
                                <strong>#{{ $order->order_number }}</strong>
                                <div class="tiny muted">{{ $order->items->sum('quantity') }} barang</div>
                            </td>
                            <td>
                                {{ $order->bakulUser?->bakulProfile?->store_name ?? '-' }}
                                <div class="tiny muted">{{ $order->bakulUser?->name }}</div>
                            </td>
                            <td>
                                <x-badge :label="$order->statusLabel()" :tone="$order->statusColor()" />
                                @if ($order->paymentConfirmation?->isPending())
                                    <div class="tiny muted">bukti menunggu verifikasi</div>
                                @endif
                            </td>
                            <td class="num">{{ rupiah($order->total) }}</td>
                            <td class="tiny">{{ tanggal_id($order->created_at) }}</td>
                            <td class="right">
                                @if ($order->status === \App\Models\Order::PENDING_PAYMENT)
                                    <a href="{{ route('payment.thank-you', $order->order_number) }}" class="btn btn--xs">Bayar</a>
                                @endif
                                <a href="{{ route('buyer.orders.show', $order->order_number) }}" class="btn btn--xs btn--outline">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $orders->links() }}
    @endif
@endsection
