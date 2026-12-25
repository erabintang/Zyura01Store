@extends('layouts.panel')

@section('title', 'Biaya Layanan Platform')
@section('heading', 'Biaya Layanan Platform')

@section('content')
    <div class="stats mb-2" style="grid-template-columns:repeat(3,minmax(0,1fr));">
        <x-stat label="Total biaya terkumpul" :value="rupiah($total)" icon="fa-percent" />
        <x-stat label="Bulan ini" :value="rupiah($bulan)" icon="fa-calendar-days" />
        <x-stat label="Transaksi tercatat" :value="$fees->total()" icon="fa-receipt" />
    </div>

    <div class="card mb-2">
        <div class="card__body">
            <p class="small muted" style="margin-top:0;">
                Skema berjalan: <strong>{{ rupiah($aturan['min']) }}</strong> sampai <strong>{{ rupiah($aturan['max']) }}</strong>
                per transaksi, mendekati batas atas saat nilai transaksi mencapai {{ rupiah($aturan['threshold']) }}.
                Nominal disimpan sebagai snapshot di kolom <code>orders.platform_fee</code> sehingga perubahan skema tidak mengubah histori.
            </p>

            <x-filter-bar
                :action="route('admin.fees.index')"
                search-placeholder="Nomor pesanan…"
                :fields="[
                    ['name' => 'dari', 'label' => 'Dari tanggal', 'type' => 'date'],
                    ['name' => 'sampai', 'label' => 'Sampai tanggal', 'type' => 'date'],
                ]"
            />
        </div>
    </div>

    @if ($fees->isEmpty())
        <x-empty title="Belum ada biaya tercatat" text="Biaya muncul otomatis setiap pesanan masuk." icon="fa-percent" />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Pesanan</th><th>Pembeli</th><th>Bakul</th><th class="num">Nilai transaksi</th><th class="num">Biaya platform</th><th>Tanggal</th></tr></thead>
                <tbody>
                    @foreach ($fees as $fee)
                        <tr>
                            <td class="strong">#{{ $fee->order?->order_number }}</td>
                            <td class="tiny">{{ $fee->order?->buyer?->name }}</td>
                            <td class="tiny">{{ $fee->order?->bakulUser?->bakulProfile?->store_name }}</td>
                            <td class="num">{{ rupiah($fee->transaction_amount) }}</td>
                            <td class="num strong">{{ rupiah($fee->fee_amount) }}</td>
                            <td class="tiny">{{ tanggal_waktu_id($fee->created_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $fees->links() }}
    @endif
@endsection
