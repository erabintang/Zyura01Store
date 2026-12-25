@extends('layouts.panel')

@section('title', 'Restock')
@section('heading', 'Pemantauan Restock')

@section('content')
    <p class="small muted">
        Semua permintaan restock dari Bakul ke Mitra, lintas kemitraan. Admin memantau agar alur stok tetap tertelusur.
    </p>

    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('admin.restock.index')"
                search-placeholder="Nama produk…"
                :fields="[
                    ['name' => 'status', 'label' => 'Status', 'options' => ['pending' => 'Menunggu', 'approved' => 'Stok Dikirim', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan']],
                    ['name' => 'mitra', 'label' => 'Mitra', 'options' => $mitra->pluck('business_name', 'slug')->all()],
                ]"
            />
        </div>
    </div>

    @if ($requests->isEmpty())
        <x-empty title="Belum ada permintaan restock" text="Permintaan dari Bakul akan tercatat di sini." icon="fa-arrows-rotate" />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Mitra</th>
                        <th>Bakul</th>
                        <th class="num">Jumlah</th>
                        <th class="num">Nilai dasar</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($requests as $row)
                        <tr>
                            <td class="strong">{{ $row->product?->name ?? '-' }}</td>
                            <td class="tiny">{{ $row->partnership?->umkmProfile?->business_name ?? '-' }}</td>
                            <td class="tiny">{{ $row->partnership?->bakulUser?->bakulProfile?->store_name ?? $row->requester?->name }}</td>
                            <td class="num">{{ $row->quantity }} pcs</td>
                            <td class="num">{{ rupiah($row->estimatedCost()) }}</td>
                            <td><x-badge :label="$row->statusLabel()" :tone="$row->statusColor()" /></td>
                            <td class="tiny">{{ tanggal_waktu_id($row->created_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $requests->links() }}
    @endif
@endsection
