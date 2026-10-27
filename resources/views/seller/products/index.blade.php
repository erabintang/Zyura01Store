@extends('layouts.panel')

@section('title', 'Produk Saya | Toko SMEXPO')
@section('panel_title', 'Produk Saya')
@section('panel_sidebar')
    @include('partials.seller-sidebar')
@endsection

@section('panel_content')
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-box-open me-2 text-warning"></i>Produk Toko {{ $store->name }}</h2>
            <a href="{{ route('seller.products.create') }}" class="btn btn-sm btn-brand"><i class="fa-solid fa-plus me-1"></i>Tambah Produk</a>
        </div>
        <div class="panel-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-6">
                    <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Cari nama produk…">
                </div>
                <div class="col-md-3">
                    <button class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-magnifying-glass me-1"></i>Cari</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Terjual</th><th>Aktif</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $product->imageUrl() }}" alt="" style="width:36px;height:36px;border-radius:6px;object-fit:cover;">
                                        <span class="text-truncate" style="max-width:200px;font-size:13px;font-weight:600;">{{ $product->name }}</span>
                                    </div>
                                </td>
                                <td style="font-size:12.5px;">{{ $product->category?->name ?? '-' }}</td>
                                <td>Rp{{ number_format($product->finalPrice(), 0, ',', '.') }}</td>
                                <td>{{ $product->stock }}</td>
                                <td>{{ $product->sold_count }}</td>
                                <td>
                                    <form method="POST" action="{{ route('seller.products.toggle', $product) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm {{ $product->is_active ? 'btn-success' : 'btn-outline-secondary' }}" title="Tampilkan/sembunyikan produk">
                                            <i class="fa-solid {{ $product->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('seller.products.edit', $product) }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                                    <form method="POST" action="{{ route('seller.products.destroy', $product) }}" class="d-inline" data-confirm="Hapus produk {{ $product->name }}?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="fa-regular fa-trash-can"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Belum ada produk. <a href="{{ route('seller.products.create') }}" class="link-all">Tambah produk pertama Anda.</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $products->links() }}</div>
        </div>
    </div>
@endsection
