@extends('layouts.panel')

@section('title', 'Restock Stok')
@section('heading', 'Minta Restock ke Mitra')

@section('content')
    <div class="flash flash--info mb-2">
        <i class="fa-solid fa-circle-info"></i>
        <div>
            Model titip jual: ajukan restock di sini, lalu Mitra menyetujui dan barang langsung dikirim ke etalase kamu
            tanpa pembayaran di muka. Harga dasar barang yang terjual disetor ke Mitra lewat menu Setoran.
        </div>
    </div>

    @php
        $hutang = $partnerships->map(fn ($p) => ['mitra' => $p->umkmProfile?->business_name, 'due' => $due[$p->id] ?? 0])
            ->filter(fn ($row) => $row['due'] > 0);
    @endphp

    @if ($hutang->isNotEmpty())
        <div class="card mb-2">
            <div class="card__body">
                <div class="strong mb-1"><i class="fa-solid fa-hand-holding-dollar"></i> Setoran belum lunas</div>
                @foreach ($hutang as $row)
                    <div class="row row--between tiny">
                        <span>{{ $row['mitra'] }}</span>
                        <span class="strong">{{ rupiah($row['due']) }}</span>
                    </div>
                @endforeach
                <p class="tiny muted mb-0 mt-1">Lunasi setoran lewat menu Setoran agar Mitra mudah menyetujui restock berikutnya.</p>
            </div>
        </div>
    @endif

    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('bakul.restock.index')"
                :search-name="null"
                :fields="[
                    ['name' => 'status', 'label' => 'Status', 'options' => ['pending' => 'Menunggu Mitra', 'approved' => 'Disetujui — Stok Dikirim', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan']],
                    ['name' => 'mitra', 'label' => 'Mitra', 'options' => $partnerships->mapWithKeys(fn ($p) => [$p->umkmProfile?->slug => $p->umkmProfile?->business_name])->filter()->all()],
                ]"
            />
        </div>
    </div>

    <div class="row row--between mb-2">
        <h2 style="font-size:1.1rem;margin:0;">{{ $requests->total() }} permintaan restock</h2>
        <a href="{{ route('bakul.restock.create') }}" class="btn"><i class="fa-solid fa-plus"></i> Minta stok</a>
    </div>

    @if ($requests->isEmpty())
        <x-empty
            title="Belum ada permintaan restock"
            text="Kalau stok barangmu habis, ajukan restock ke Mitra pemasokmu."
            icon="fa-boxes-stacked"
            :action="route('bakul.restock.create')"
            action-label="Minta stok"
        />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Mitra</th>
                        <th class="num">Jumlah</th>
                        <th class="num">Nilai dasar</th>
                        <th>Status</th>
                        <th>Pengiriman Stok</th>
                        <th>Diajukan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($requests as $row)
                        <tr>
                            <td class="strong">
                                {{ $row->product?->name ?? '-' }}
                                <div class="tiny muted">{{ $row->priceOption?->label ?? 'Opsi harga belum dipilih' }}</div>
                            </td>
                            <td class="tiny">{{ $row->partnership?->umkmProfile?->business_name ?? '-' }}</td>
                            <td class="num">{{ $row->quantity }} pcs</td>
                            <td class="num">{{ rupiah($row->estimatedCost()) }}</td>
                            <td>
                                <x-badge :label="$row->statusLabel()" :tone="$row->statusColor()" />
                                @if ($row->rejection_reason)
                                    <div class="tiny muted">{{ $row->rejection_reason }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($row->distribution_id)
                                    <span class="badge badge--success">Stok sudah masuk</span>
                                @elseif ($row->isPending())
                                    <span class="tiny muted">Menunggu persetujuan Mitra</span>
                                @else
                                    <span class="tiny muted">—</span>
                                @endif
                            </td>
                            <td class="tiny">{{ tanggal_waktu_id($row->created_at) }}</td>
                            <td>
                                @if ($row->isPending())
                                    <form method="POST" action="{{ route('bakul.restock.cancel', $row->id) }}" data-async>
                                        @csrf
                                        <button class="btn btn--xs btn--outline" type="submit">Batalkan</button>
                                    </form>
                                @else
                                    <span class="tiny muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $requests->links() }}
    @endif
@endsection
