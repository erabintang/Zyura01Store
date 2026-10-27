@extends('layouts.app')

@section('title', 'Semua Toko UMKM | SMEXPO')

@section('content')
    <div class="container">
        <nav class="crumbs" aria-label="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Semua Toko</span>
        </nav>

        <div class="page-head">
            <h1 class="page-title">Semua Toko</h1>
            <p class="page-desc">Temukan toko UMKM binaan Pertamina dari seluruh Indonesia.</p>
        </div>

        <div class="panel p-3 mb-3">
            <form method="GET" action="{{ route('stores.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Cari Toko</label>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Nama toko…">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Semua Kategori</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Lokasi</label>
                    <select name="province" class="form-select form-select-sm">
                        <option value="">Semua Provinsi</option>
                        @foreach (array_keys($provinces) as $province)
                            <option value="{{ $province }}" @selected(($filters['province'] ?? '') === $province)>{{ $province }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-navy btn-sm flex-fill" type="submit"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('stores.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                </div>
            </form>
        </div>

        @if ($stores->isEmpty())
            <div class="panel">
                <div class="empty-state">
                    <div class="icon"><i class="fa-solid fa-store-slash"></i></div>
                    <h4>Toko tidak ditemukan</h4>
                    <p>Coba ubah kata kunci atau filter lokasi.</p>
                    <a href="{{ route('stores.index') }}" class="btn btn-navy btn-sm">Lihat Semua Toko</a>
                </div>
            </div>
        @else
            <div class="row g-3">
                @foreach ($stores as $store)
                    <div class="col-lg-3 col-md-4 col-6">
                        <a href="{{ route('stores.show', $store) }}" class="store-card w-100" style="flex:1 1 auto;">
                            <img src="{{ asset($store->logo ?: 'assets/img/products/p01.jpg') }}" alt="{{ $store->name }}" class="store-logo">
                            <h4>{{ $store->name }}</h4>
                            <div class="loc"><i class="fa-solid fa-location-dot"></i> {{ $store->location() }}</div>
                            @if ($store->is_official)
                                <span class="official-pill"><i class="fa-solid fa-circle-check"></i> Official Store</span>
                            @endif
                            <div class="store-stats">
                                <div><strong>{{ number_format($store->products_count) }}</strong> Produk</div>
                                <div><strong>{{ number_format($store->followers, 0, ',', '.') }}</strong> Pengikut</div>
                                <div><strong>{{ number_format((float) $store->rating, 1) }}</strong> Rating</div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">{{ $stores->links() }}</div>
        @endif
    </div>
@endsection
