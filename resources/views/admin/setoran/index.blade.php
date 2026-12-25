@extends('layouts.panel')

@section('title', 'Setoran & Piutang')
@section('heading', 'Setoran & Piutang')

@section('content')
    <div class="stats mb-2" style="grid-template-columns:repeat(2,minmax(0,1fr));">
        <x-stat label="Piutang berjalan" :value="rupiah($totalDue)" icon="fa-hand-holding-dollar" hint="Tagihan belum lunas" />
        <x-stat label="Total sudah disetor" :value="rupiah($totalPaid)" icon="fa-circle-check" />
    </div>

    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('admin.settlements.index')"
                search-placeholder="Nomor setoran…"
                :fields="[
                    ['name' => 'status', 'label' => 'Status', 'options' => ['open' => 'Belum dibayar', 'partial' => 'Sebagian', 'paid' => 'Lunas', 'overdue' => 'Jatuh tempo']],
                    ['name' => 'mitra', 'label' => 'Mitra', 'options' => $mitra->pluck('business_name', 'id')->all()],
                ]"
            />
        </div>
    </div>

    @if ($settlements->isEmpty())
        <x-empty title="Belum ada setoran" text="Tagihan setoran terbentuk setelah pesanan selesai." icon="fa-hand-holding-dollar" />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nomor</th><th>Bakul</th><th>Mitra</th><th class="num">Tagihan</th><th class="num">Dibayar</th><th>Status</th><th>Jatuh tempo</th></tr></thead>
                <tbody>
                    @foreach ($settlements as $settlement)
                        <tr>
                            <td class="strong">{{ $settlement->settlement_number }}</td>
                            <td class="tiny">{{ $settlement->bakulUser?->bakulProfile?->store_name }}</td>
                            <td class="tiny">{{ $settlement->umkmProfile?->business_name }}</td>
                            <td class="num">{{ rupiah($settlement->amount_due) }}</td>
                            <td class="num">{{ rupiah($settlement->amount_paid) }}</td>
                            <td><x-badge :label="$settlement->statusLabel()" :tone="$settlement->statusColor()" /></td>
                            <td class="tiny">{{ $settlement->due_date ? tanggal_id($settlement->due_date) : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $settlements->links() }}
    @endif
@endsection
