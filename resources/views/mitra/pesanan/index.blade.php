@extends('layouts.panel')

@section('title', 'Pesanan Masuk')
@section('heading', 'Pesanan dari Bakul')

@section('content')
    <div class="card mb-2">
        <div class="card__body">
            <div class="tabs mb-2">
                <a href="{{ route('mitra.orders.index') }}" class="{{ ! request('status') ? 'active' : '' }}">Semua</a>
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('mitra.orders.index', ['status' => $key]) }}" class="{{ request('status') === $key ? 'active' : '' }}">{{ $label }}</a>
                @endforeach
            </div>

            <x-filter-bar
                :action="route('mitra.orders.index')"
                search-placeholder="Nomor pesanan…"
                search-name="cari"
                :fields="[['name' => 'status', 'label' => 'Status', 'options' => $tabs]]"
            />
        </div>
    </div>

    @if ($orders->isEmpty())
        <x-empty title="Belum ada pesanan" text="Pesanan dari etalase Bakul akan muncul di sini." icon="fa-receipt" />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Pesanan</th><th>Bakul</th><th>Pembeli</th><th>Status</th><th class="num">Total</th><th></th></tr></thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td>
                                <strong>#{{ $order->order_number }}</strong>
                                <div class="tiny muted">{{ tanggal_id($order->created_at) }}</div>
                            </td>
                            <td>{{ $order->bakulUser?->bakulProfile?->store_name ?? $order->bakulUser?->name }}</td>
                            <td>{{ $order->buyer?->name }}</td>
                            <td><x-badge :label="$order->statusLabel()" :tone="$order->statusColor()" /></td>
                            <td class="num">{{ rupiah($order->total) }}</td>
                            <td class="right"><a href="{{ route('mitra.orders.show', $order->order_number) }}" class="btn btn--xs btn--outline">Detail</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $orders->links() }}
    @endif
@endsection
