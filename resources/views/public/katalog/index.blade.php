@extends('layouts.app')

@section('title', isset($category) ? $category->name . ' — Katalog ZYURA01' : 'Katalog Produk UMKM — ZYURA01 Store')

@section('content')
    <div class="wrap page">
        <div class="section-head">
            <div>
                <h1 class="mb-1">{{ isset($category) ? $category->name : 'Katalog produk' }}</h1>
                <p class="mb-0">
                    {{ $products->total() }} produk dari Mitra UMKM Brebes. Harga yang tampil adalah harga di etalase Bakul.
                </p>
            </div>
            <div class="row">
                <span class="badge badge--brand"><i class="fa-solid fa-circle-info"></i> Stok & harga real-time</span>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card__body">
                <x-filter-bar
                    :action="isset($category) ? route('catalog.category', $category->slug) : route('catalog.index')"
                    search-placeholder="Nama produk, bahan, atau mitra…"
                    :fields="[
                        ['name' => 'kategori', 'label' => 'Kategori', 'options' => $categories->pluck('name', 'slug')->all()],
                        ['name' => 'mitra', 'label' => 'Mitra UMKM', 'options' => $mitra->pluck('business_name', 'slug')->all()],
                        ['name' => 'urut', 'label' => 'Urutkan', 'options' => ['termurah' => 'Harga terendah', 'termahal' => 'Harga tertinggi', 'populer' => 'Paling laris']],
                    ]"
                />

                <div class="row mt-2">
                    <label class="check">
                        <input type="checkbox" form="" disabled checked>
                        <span class="tiny muted">Tips: centang “Stok siap kirim” lewat tautan di bawah untuk melihat etalase yang bisa langsung dibeli.</span>
                    </label>
                    <a href="{{ route('catalog.index', ['tersedia' => 1] + request()->except('tersedia')) }}" class="btn btn--xs btn--outline">
                        Stok siap kirim
                    </a>
                </div>
            </div>
        </div>

        @if ($rekomendasi->isNotEmpty())
            <section class="mb-3">
                <div class="section-head">
                    <div>
                        <h2 style="font-size:1.1rem;">Rekomendasi mirip “{{ request('q') }}”</h2>
                        <p>Content-based filtering (TF-IDF + cosine similarity).</p>
                    </div>
                </div>
                <div class="product-grid">
                    @foreach ($rekomendasi as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($products->isEmpty())
            <x-empty
                title="Produk tidak ditemukan"
                text="Coba kata kunci lain, longgarkan filter harga, atau lihat seluruh katalog."
                icon="fa-magnifying-glass"
                :action="route('catalog.index')"
                action-label="Reset filter"
            />
        @else
            <div class="product-grid">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>

            {{ $products->links() }}
        @endif
    </div>
@endsection
