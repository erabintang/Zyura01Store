@extends('layouts.app')

@section('title', $store->name.' | Toko SMEXPO')

@section('content')
    <div class="container">
        <nav class="crumbs" aria-label="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <i class="fa-solid fa-chevron-right"></i>
            <a href="{{ route('stores.index') }}">Semua Toko</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>{{ $store->name }}</span>
        </nav>

        <div class="panel overflow-hidden mb-4">
            <div style="height:150px;background:linear-gradient(120deg,#0b1b2b,#1b3a55);position:relative;">
                @if ($store->banner)
                    <img src="{{ asset($store->banner) }}" alt="Banner {{ $store->name }}" style="width:100%;height:100%;object-fit:cover;">
                @endif
            </div>
            <div class="p-3 p-lg-4 d-flex flex-wrap gap-3 align-items-center" style="margin-top:-42px;">
                <img src="{{ asset($store->logo ?: 'assets/img/products/p01.jpg') }}" alt="{{ $store->name }}"
                     style="width:84px;height:84px;border-radius:16px;object-fit:cover;border:4px solid #fff;background:#fff;">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h1 class="mb-0" style="font-size:21px;font-weight:800;">{{ $store->name }}</h1>
                        @if ($store->is_official)
                            <span class="official-pill"><i class="fa-solid fa-circle-check"></i> Official Store</span>
                        @endif
                    </div>
                    <div class="d-flex flex-wrap gap-3 mt-1 text-muted-sm">
                        <span><i class="fa-solid fa-location-dot" style="color:var(--blue-truck)"></i> {{ $store->location() }}, {{ $store->province }}</span>
                        <span><i class="fa-solid fa-star" style="color:#f0a500"></i> {{ number_format((float) $store->rating, 1) }}</span>
                        <span><i class="fa-solid fa-user-group"></i> {{ number_format($store->followers, 0, ',', '.') }} pengikut</span>
                        <span><i class="fa-solid fa-box"></i> {{ number_format($store->products()->count()) }} produk</span>
                        <span><i class="fa-solid fa-bag-shopping"></i> {{ number_format($totalSold, 0, ',', '.') }} terjual</span>
                    </div>
                </div>
                @auth
                    <form method="POST" action="{{ route('chat.start', $store) }}">
                        @csrf
                        <button class="btn btn-navy btn-sm" type="submit"><i class="fa-regular fa-comments me-1"></i> Hubungi Penjual</button>
                    </form>
                @endauth
            </div>
            @if ($store->description)
                <div class="px-3 px-lg-4 pb-3">
                    <p class="mb-0" style="font-size:12.5px;color:#4a5663;line-height:1.7;">{{ $store->description }}</p>
                </div>
            @endif
        </div>

        <div class="section-head mb-2">
            <div>
                <h2 class="section-title">Produk Toko</h2>
                <p class="section-sub">Semua produk yang dijual oleh {{ $store->name }}</p>
            </div>
            <span class="result-count">{{ $products->total() }} produk</span>
        </div>

        @if ($products->isEmpty())
            <div class="panel">
                <div class="empty-state">
                    <div class="icon"><i class="fa-solid fa-box-open"></i></div>
                    <h4>Belum ada produk</h4>
                    <p>{{ $store->name }} belum mengunggah produk.</p>
                </div>
            </div>
        @else
            <div class="product-grid">
                @foreach ($products as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
            <div class="mt-4">{{ $products->links() }}</div>
        @endif
    </div>
@endsection
