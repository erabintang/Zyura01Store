@extends('layouts.panel')

@section('title', 'Permintaan Restock')
@section('heading', 'Permintaan Restock dari Bakul')

@section('content')
    <div class="flash flash--info mb-2">
        <i class="fa-solid fa-circle-info"></i>
        <div>
            Model titip jual: menyetujui permintaan berarti barang langsung dikirim ke etalase Bakul.
            Stok Mitra berkurang, stok Bakul bertambah, dan Bakul menyetor harga dasar hanya untuk barang yang terjual.
        </div>
    </div>

    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('mitra.restock.index')"
                search-placeholder="Nama produk…"
                :fields="[
                    ['name' => 'status', 'label' => 'Status', 'options' => ['pending' => 'Menunggu', 'approved' => 'Disetujui — Stok Dikirim', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan']],
                    ['name' => 'bakul', 'label' => 'Bakul', 'options' => $partnerships->mapWithKeys(fn ($p) => [$p->bakul_user_id => ($p->bakulUser?->bakulProfile?->store_name ?? $p->bakulUser?->name)])->all()],
                ]"
            />
        </div>
    </div>

    <h2 style="font-size:1.1rem;">{{ $requests->total() }} permintaan</h2>

    @if ($requests->isEmpty())
        <x-empty title="Belum ada permintaan restock" text="Permintaan dari Bakul akan muncul di sini." icon="fa-arrows-rotate" />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Bakul</th>
                        <th class="num">Jumlah</th>
                        <th class="num">Nilai dasar</th>
                        <th>Status</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($requests as $row)
                        <tr>
                            <td class="strong">
                                {{ $row->product?->name ?? '-' }}
                                <div class="tiny muted">{{ $row->priceOption?->label ?? 'Opsi harga otomatis' }}</div>
                            </td>
                            <td class="tiny">
                                {{ $row->partnership?->bakulUser?->bakulProfile?->store_name ?? $row->partnership?->bakulUser?->name }}
                                @php($sisa = $due[$row->partnership_id] ?? 0)
                                @if ($sisa > 0)
                                    <div class="muted">Setoran belum lunas: {{ rupiah($sisa) }}</div>
                                @endif
                            </td>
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
                                    <span class="badge badge--success">Stok dikirim</span>
                                @elseif ($row->latestPayment)
                                    <x-badge :label="$row->paymentStatusLabel()" :tone="$row->paymentStatusColor()" />
                                    @if ($row->latestPayment->proofUrl())
                                        <a href="{{ $row->latestPayment->proofUrl() }}" target="_blank" rel="noopener" class="tiny" style="display:block;text-decoration:underline;">Lihat bukti</a>
                                    @endif
                                @else
                                    <span class="tiny muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($row->isPending())
                                    <div class="row" style="gap:4px;">
                                        <form method="POST" action="{{ route('mitra.restock.approve', $row->id) }}" data-async>
                                            @csrf
                                            <button class="btn btn--xs" type="submit">Setujui &amp; kirim</button>
                                        </form>

                                        <form method="POST" action="{{ route('mitra.restock.reject', $row->id) }}" class="row" style="gap:4px;" data-async>
                                            @csrf
                                            <input type="text" name="reason" maxlength="300" placeholder="Alasan tolak" style="width:130px;padding:4px 6px;font-size:11px;">
                                            <button class="btn btn--xs btn--outline" type="submit">Tolak</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="tiny muted">{{ $row->decided_at ? tanggal_waktu_id($row->decided_at) : '—' }}</span>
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
