@extends('layouts.panel')

@section('title', 'Kelola Produk | Admin SMEXPO')
@section('panel_title', 'Kelola Produk')
@section('panel_sidebar')
    @include('partials.admin-sidebar')
@endsection

@section('panel_content')
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-box-open me-2 text-warning"></i>Semua Produk</h2>
            <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-brand"><i class="fa-solid fa-plus me-1"></i>Tambah Produk</a>
        </div>
        <div class="panel-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Cari nama produk…">
                </div>
                <div class="col-md-4">
                    <select name="store_id" class="form-select form-select-sm">
                        <option value="">Semua toko</option>
                        @foreach ($stores as $store)
                            <option value="{{ $store->id }}" @selected($selectedStore === $store->id)>{{ $store->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-sm btn-outline-secondary w-100"><i class="fa-solid fa-filter me-1"></i>Terapkan</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>Produk</th><th>Toko</th><th>Harga</th><th>Stok</th><th>Terjual</th><th>Aktif</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $product->imageUrl() }}" alt="" style="width:36px;height:36px;border-radius:6px;object-fit:cover;">
                                        <div class="min-w-0">
                                            <span class="d-block text-truncate" style="max-width:220px;font-size:13px;font-weight:600;">{{ $product->name }}</span>
                                            <small class="text-muted">{{ $product->category?->name ?? '-' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td style="font-size:12.5px;">{{ $product->store?->name ?? '-' }}</td>
                                <td>Rp{{ number_format($product->finalPrice(), 0, ',', '.') }}</td>
                                <td>{{ $product->stock }}</td>
                                <td>{{ $product->sold_count }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.products.toggle', $product) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm {{ $product->is_active ? 'btn-success' : 'btn-outline-secondary' }}" title="Ubah status aktif">
                                            <i class="fa-solid {{ $product->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="d-inline" data-confirm="Hapus produk {{ $product->name }}?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="fa-regular fa-trash-can"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada produk.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $products->links() }}</div>
        </div>
    </div>
@endsection
