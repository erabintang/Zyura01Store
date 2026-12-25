@extends('layouts.panel')

@section('title', 'Pesanan Toko')
@section('heading', 'Pesanan Toko')

@section('content')
    <div class="card mb-2">
        <div class="card__body">
            <div class="tabs mb-2">
                <a href="{{ route('bakul.orders.index') }}" class="{{ ! request('status') ? 'active' : '' }}">Semua</a>
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('bakul.orders.index', ['status' => $key]) }}" class="{{ request('status') === $key ? 'active' : '' }}">{{ $label }}</a>
                @endforeach
            </div>

            <x-filter-bar
                :action="route('bakul.orders.index')"
                search-placeholder="Nomor pesanan atau nama pembeli…"
                search-name="cari"
                :fields="[
                    ['name' => 'status', 'label' => 'Status', 'options' => $tabs],
                    ['name' => 'dari', 'label' => 'Dari tanggal', 'type' => 'date'],
                ]"
            />
        </div>
    </div>

    @if ($orders->isEmpty())
        <x-empty title="Belum ada pesanan" text="Buka etalase dan bagikan tautan toko agar pembeli datang." icon="fa-receipt" :action="route('bakul.etalase.index')" action-label="Buka etalase" />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Pesanan</th><th>Pembeli</th><th>Status</th><th>Bukti bayar</th><th class="num">Total</th><th></th></tr></thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td>
                                <strong>#{{ $order->order_number }}</strong>
                                <div class="tiny muted">{{ tanggal_id($order->created_at) }}</div>
                            </td>
                            <td>{{ $order->buyer?->name }}<div class="tiny muted">{{ $order->buyer?->phone }}</div></td>
                            <td><x-badge :label="$order->statusLabel()" :tone="$order->statusColor()" /></td>
                            <td>
                                @if ($order->paymentConfirmation)
                                    <x-badge :label="$order->paymentConfirmation->statusLabel()" :tone="$order->paymentConfirmation->statusColor()" />
                                @else
                                    <span class="tiny muted">Belum ada</span>
                                @endif
                            </td>
                            <td class="num">{{ rupiah($order->total) }}</td>
                            <td class="right">
                                @if ($order->paymentConfirmation?->isPending())
                                    <form method="POST" action="{{ route('bakul.payments.verify', $order->paymentConfirmation->id) }}" data-async style="display:inline;">
                                        @csrf
                                        <button class="btn btn--xs btn--success" type="submit">Verifikasi</button>
                                    </form>
                                @endif
                                <a href="{{ route('bakul.orders.show', $order->order_number) }}" class="btn btn--xs btn--outline">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $orders->links() }}
    @endif
@endsection
