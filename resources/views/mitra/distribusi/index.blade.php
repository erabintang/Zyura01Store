@extends('layouts.panel')

@section('title', 'Distribusi Stok')
@section('heading', 'Distribusi Stok ke Bakul')

@section('content')
    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('mitra.distributions.index')"
                search-placeholder="Nama produk…"
                :fields="[
                    ['name' => 'mitra_bakul', 'label' => 'Bakul', 'options' => $partnerships->mapWithKeys(fn ($p) => [$p->bakul_user_id => ($p->bakulUser?->bakulProfile?->store_name ?? $p->bakulUser?->name)])->all()],
                    ['name' => 'dari', 'label' => 'Dari tanggal', 'type' => 'date'],
                ]"
            />
        </div>
    </div>

    <div class="row row--between mb-2">
        <h2 style="font-size:1.1rem;margin:0;">{{ $distributions->total() }} catatan distribusi</h2>
        <a href="{{ route('mitra.distributions.create') }}" class="btn"><i class="fa-solid fa-plus"></i> Catat distribusi</a>
    </div>

    @if ($distributions->isEmpty())
        <x-empty title="Belum ada distribusi" text="Catat penyerahan stok ke Bakul agar stok Mitra dan Bakul tetap konsisten." icon="fa-truck-ramp-box" :action="route('mitra.distributions.create')" action-label="Catat distribusi" />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Produk</th><th>Bakul</th><th class="num">Jumlah</th><th class="num">Harga dasar</th><th class="num">Harga jual</th><th>Tanggal</th></tr>
                </thead>
                <tbody>
                    @foreach ($distributions as $distribution)
                        <tr>
                            <td class="strong">{{ $distribution->product?->name }}</td>
                            <td>{{ $distribution->partnership?->bakulUser?->bakulProfile?->store_name ?? '-' }}</td>
                            <td class="num">{{ $distribution->quantity }} pcs</td>
                            <td class="num">{{ rupiah($distribution->base_price_snapshot) }}</td>
                            <td class="num">{{ rupiah($distribution->sell_price_snapshot) }}</td>
                            <td class="tiny">{{ tanggal_waktu_id($distribution->created_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $distributions->links() }}
    @endif
@endsection
