@extends('layouts.panel')

@section('title', 'Setoran Bakul')
@section('heading', 'Setoran Bakul')

@section('content')
    <div class="stats mb-2" style="grid-template-columns:repeat(2,minmax(0,1fr));">
        <x-stat label="Total piutang" :value="rupiah($totalPiutang)" icon="fa-hand-holding-dollar" hint="Belum disetor Bakul" />
        <x-stat label="Tagihan tampil" :value="$settlements->total()" icon="fa-file-invoice" />
    </div>

    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('mitra.settlements.index')"
                search-placeholder="Nomor setoran…"
                :fields="[['name' => 'status', 'label' => 'Status', 'options' => ['open' => 'Belum dibayar', 'partial' => 'Sebagian', 'paid' => 'Lunas', 'overdue' => 'Jatuh tempo']]]"
            />
        </div>
    </div>

    @if ($settlements->isEmpty())
        <x-empty title="Belum ada tagihan setoran" text="Setoran terbentuk otomatis setelah pesanan selesai." icon="fa-hand-holding-dollar" />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nomor</th><th>Bakul</th><th class="num">Tagihan</th><th class="num">Dibayar</th><th>Status</th><th>Jatuh tempo</th><th></th></tr></thead>
                <tbody>
                    @foreach ($settlements as $settlement)
                        <tr>
                            <td class="strong">{{ $settlement->settlement_number }}</td>
                            <td>{{ $settlement->bakulUser?->bakulProfile?->store_name ?? $settlement->bakulUser?->name }}</td>
                            <td class="num">{{ rupiah($settlement->amount_due) }}</td>
                            <td class="num">{{ rupiah($settlement->amount_paid) }}</td>
                            <td><x-badge :label="$settlement->statusLabel()" :tone="$settlement->statusColor()" /></td>
                            <td class="tiny">{{ tanggal_id($settlement->due_date) }}</td>
                            <td class="right"><a href="{{ route('mitra.settlements.show', $settlement->id) }}" class="btn btn--xs btn--outline">Detail</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $settlements->links() }}
    @endif
@endsection
