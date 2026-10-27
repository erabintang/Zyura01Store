@extends('layouts.panel')

@section('title', 'Pesanan | Admin SMEXPO')
@section('panel_title', 'Kelola Pesanan')
@section('panel_sidebar')
    @include('partials.admin-sidebar')
@endsection

@section('panel_content')
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-receipt me-2 text-warning"></i>Semua Pesanan</h2>
            <form method="GET" class="d-flex gap-2">
                <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="No. pesanan / nama…" style="width:220px;">
                @if ($activeTab !== 'all')<input type="hidden" name="status" value="{{ $activeTab }}">@endif
                <button class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
        </div>
        <div class="panel-body">
            <ul class="nav nav-pills mb-3 flex-wrap gap-1">
                @foreach ($tabs as $key => $label)
                    <li class="nav-item">
                        <a class="nav-link py-1 px-2 {{ $activeTab === $key ? 'active' : '' }}"
                           href="{{ route('admin.orders.index', array_filter(['status' => $key !== 'all' ? $key : null, 'q' => $q])) }}">
                            {{ $label }} <span class="badge {{ $activeTab === $key ? 'bg-light text-dark' : 'bg-secondary' }}">{{ $key === 'all' ? $orders->total() : (int) ($counts[$key] ?? 0) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>No. Pesanan</th><th>Pembeli</th><th>Toko</th><th>Item</th><th>Total</th><th>Status</th><th>Tanggal</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $order) }}" class="link-all">{{ $order->order_number }}</a></td>
                                <td style="font-size:12.5px;">{{ $order->user?->name ?? '-' }}</td>
                                <td style="font-size:12.5px;">{{ $order->store?->name ?? '-' }}</td>
                                <td>{{ $order->items->sum('quantity') }}</td>
                                <td>Rp{{ number_format($order->total, 0, ',', '.') }}</td>
                                <td><span class="badge bg-{{ \App\Models\Order::COLORS[$order->status] ?? 'secondary' }}">{{ \App\Models\Order::LABELS[$order->status] ?? $order->status }}</span></td>
                                <td style="font-size:12px;">{{ tanggal_id($order->created_at) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada pesanan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $orders->links() }}</div>
        </div>
    </div>
@endsection
