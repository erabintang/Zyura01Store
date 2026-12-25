@extends('layouts.panel')

@section('title', 'Produk Mitra')
@section('heading', 'Produk Master')

@section('content')
    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('mitra.products.index')"
                search-placeholder="Nama produk…"
                :fields="[
                    ['name' => 'kategori', 'label' => 'Kategori', 'options' => $categories->pluck('name', 'id')->all()],
                    ['name' => 'status', 'label' => 'Status', 'options' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']],
                    ['name' => 'stok', 'label' => 'Stok', 'options' => ['rendah' => '≤ 10 unit']],
                ]"
            />
        </div>
    </div>

    <div class="row row--between mb-2">
        <h2 style="font-size:1.1rem;margin:0;">{{ $products->total() }} produk</h2>
        <a href="{{ route('mitra.products.create') }}" class="btn"><i class="fa-solid fa-plus"></i> Produk baru</a>
    </div>

    @if ($products->isEmpty())
        <x-empty title="Belum ada produk" text="Tambah produk pertama, lalu buat opsi harga untuk Bakul." icon="fa-box-open" :action="route('mitra.products.create')" action-label="Tambah produk" />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th class="num">Harga dasar</th>
                        <th class="num">Stok mitra</th>
                        <th class="num">Stok bakul</th>
                        <th>Opsi harga</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        <tr>
                            <td>
                                <div class="row" style="gap:8px;">
                                    <img class="thumb" style="width:42px;height:42px;" src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy">
                                    <div style="min-width:0;">
                                        <a class="strong" href="{{ route('mitra.products.edit', $product->slug) }}">{{ Str::limit($product->name, 42) }}</a>
                                        <div class="tiny muted">/{{ $product->slug }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="tiny">{{ $product->category?->name }}</td>
                            <td class="num">{{ rupiah($product->base_price) }}</td>
                            <td class="num">{{ $product->stock_mitra }}</td>
                            <td class="num">{{ (int) $product->stok_bakul }}</td>
                            <td class="num">{{ $product->price_options_count }}</td>
                            <td><x-badge :label="$product->is_active ? 'Aktif' : 'Nonaktif'" :tone="$product->is_active ? 'success' : 'muted'" /></td>
                            <td class="right nowrap">
                                <form method="POST" action="{{ route('mitra.products.toggle', $product->slug) }}" data-async>
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn--xs btn--outline" type="submit">{{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <a href="{{ route('mitra.products.edit', $product->slug) }}" class="btn btn--xs btn--cocoa">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $products->links() }}
    @endif
@endsection
