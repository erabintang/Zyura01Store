@extends('layouts.panel')

@section('title', 'Semua Pesanan')
@section('heading', 'Semua Pesanan')

@section('content')
    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('admin.orders.index')"
                search-placeholder="Nomor pesanan atau nama pembeli…"
                search-name="cari"
                :fields="[
                    ['name' => 'status', 'label' => 'Status', 'options' => $tabs],
                    ['name' => 'dari', 'label' => 'Dari tanggal', 'type' => 'date'],
                ]"
            />
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Pesanan</th><th>Toko Bakul</th><th>Mitra</th><th>Status</th><th class="num">Biaya</th><th class="num">Total</th><th></th></tr></thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td>
                            <strong>#{{ $order->order_number }}</strong>
                            <div class="tiny muted">{{ tanggal_id($order->created_at) }} · {{ $order->buyer?->name }}</div>
                        </td>
                        <td class="tiny">{{ $order->bakulUser?->bakulProfile?->store_name }}</td>
                        <td class="tiny">{{ $order->umkmProfile?->business_name }}</td>
                        <td><x-badge :label="$order->statusLabel()" :tone="$order->statusColor()" /></td>
                        <td class="num">{{ rupiah($order->platform_fee) }}</td>
                        <td class="num">{{ rupiah($order->total) }}</td>
                        <td class="right"><a href="{{ route('admin.orders.show', $order->order_number) }}" class="btn btn--xs btn--outline">Detail</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $orders->links() }}
@endsection
