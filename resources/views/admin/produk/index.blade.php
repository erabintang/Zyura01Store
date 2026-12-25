@extends('layouts.panel')

@section('title', 'Semua Produk')
@section('heading', 'Semua Produk')

@section('content')
    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('admin.products.index')"
                search-placeholder="Nama produk…"
                :fields="[
                    ['name' => 'kategori', 'label' => 'Kategori', 'options' => $categories->pluck('name', 'id')->all()],
                    ['name' => 'mitra', 'label' => 'Mitra', 'options' => $mitra->pluck('business_name', 'id')->all()],
                    ['name' => 'status', 'label' => 'Status', 'options' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']],
                ]"
            />
        </div>
    </div>

    @if ($products->isEmpty())
        <x-empty title="Tidak ada produk" text="Produk yang dibuat Mitra akan muncul di sini." icon="fa-box-open" />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Produk</th><th>Mitra</th><th>Kategori</th><th class="num">Stok Mitra</th><th class="num">Bakul</th><th class="num">Harga dasar</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach ($products as $product)
                        <tr>
                            <td>
                                <div class="row" style="gap:8px;">
                                    <img class="thumb" style="width:40px;height:40px;" src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy">
                                    <div>
                                        <span class="strong">{{ Str::limit($product->name, 40) }}</span>
                                        <div class="tiny muted">{{ Str::limit($product->tags ? implode(', ', $product->tagsArray()) : '', 40) }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="tiny">{{ $product->umkmProfile?->business_name }}</td>
                            <td class="tiny">{{ $product->category?->name }}</td>
                            <td class="num">{{ $product->stock_mitra }}</td>
                            <td class="num">{{ $product->reseller_products_count }}</td>
                            <td class="num">{{ rupiah($product->base_price) }}</td>
                            <td><x-badge :label="$product->is_active ? 'Aktif' : 'Nonaktif'" :tone="$product->is_active ? 'success' : 'muted'" /></td>
                            <td class="right">
                                <form method="POST" action="{{ route('admin.products.toggle', $product->slug) }}" data-async>
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn--xs btn--outline" type="submit">{{ $product->is_active ? 'Tarik' : 'Aktifkan' }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $products->links() }}
    @endif
@endsection
