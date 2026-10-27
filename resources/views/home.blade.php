@extends('layouts.app')

@section('title', 'SMEXPO — Marketplace UMKM Binaan Pertamina')
@section('body_class', 'page-home')

@section('content')
    {{-- ============================= BANNER ============================= --}}
    <section class="headline">
        <div class="container">
            <div class="hero-slider" data-hero-slider>
                <div class="hero-track">
                    @forelse ($banners as $banner)
                        <div class="hero-slide">
                            <a href="{{ url($banner->link ?? '/produk') }}" aria-label="{{ $banner->title }}">
                                <img src="{{ asset($banner->image) }}" alt="{{ $banner->title }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}">
                            </a>
                        </div>
                    @empty
                        <div class="hero-slide">
                            <a href="{{ route('products.index') }}">
                                <img src="{{ asset('assets/img/banners/hero1.webp') }}" alt="SMEXPO Pertamina">
                            </a>
                        </div>
                    @endforelse
                </div>

                @if ($banners->count() > 1)
                    <button type="button" class="hero-nav hero-prev" aria-label="Banner sebelumnya"><i class="fa-solid fa-chevron-left"></i></button>
                    <button type="button" class="hero-nav hero-next" aria-label="Banner berikutnya"><i class="fa-solid fa-chevron-right"></i></button>
                    <div class="hero-dots">
                        @foreach ($banners as $banner)
                            <button type="button" class="{{ $loop->first ? 'active' : '' }}" aria-label="Banner {{ $loop->iteration }}"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- ======================== KATALOG PILIHAN ======================== --}}
    <section class="home-section">
        <div class="container">
            <div class="section-head section-head-center">
                <h2 class="section-title"><span>Katalog Pilihan</span></h2>
            </div>

            <div class="catalog-menu">
                @foreach ($categories as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="catalog-menu-link">
                        <span class="catalog-img">
                            <i class="fa-solid {{ $category->icon ?? 'fa-box-open' }}"></i>
                        </span>
                        <span class="catalog-title">{{ $category->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ========================= HAMPERS LEBARAN ====================== --}}
    <section class="home-section">
        <div class="container">
            <div class="section-head">
                <h2 class="section-title"><span>Hampers Lebaran</span></h2>
                <a href="{{ route('products.index', ['hampers' => 1]) }}" class="title-link">Lihat Semua</a>
            </div>

            <div class="product-wrap">
                @forelse ($hampers as $product)
                    @include('partials.product-card', ['product' => $product])
                @empty
                    <p class="text-muted-sm">Belum ada hampers tersedia.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- ======================= ADA YANG BARU, NIH ===================== --}}
    <section class="home-section">
        <div class="container">
            <div class="section-head">
                <h2 class="section-title"><span>Ada Yang Baru, Nih</span></h2>
                <a href="{{ route('products.index', ['sort' => 'newest']) }}" class="title-link">Lihat Semua</a>
            </div>

            <div class="product-wrap">
                @foreach ($newProducts as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================= VIDEO ============================ --}}
    <section class="home-section" id="video">
        <div class="container">
            <div class="section-head">
                <h2 class="section-title"><span>Video</span></h2>
                <a href="{{ route('products.index') }}" class="title-link">Lihat Semua</a>
            </div>

            <div class="video-list">
                @foreach ($videos as $video)
                    <a href="{{ route('videos.show', $video) }}" class="video-card">
                        <img src="{{ asset($video->thumbnail) }}" alt="{{ $video->title }}" loading="lazy">
                        <span class="video-overlay"></span>
                        <div class="video-caption">
                            <h4>{{ $video->title }}</h4>
                        </div>
                        <span class="video-views"><i class="fa-solid fa-eye"></i> {{ number_format($video->views, 0, ',', '.') }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ======================== REKOMENDASI TOKO ====================== --}}
    <section class="home-section">
        <div class="container">
            <div class="section-head">
                <h2 class="section-title"><span>Rekomendasi Toko</span></h2>
            </div>

            <div class="official-row">
                <div class="official-banner">
                    <strong>OFFICIAL STORE</strong>
                    <p>Nikmati membeli barang asli dari berbagai toko resmi</p>
                    <a href="{{ route('stores.index') }}" class="btn-official">Lihat semua</a>
                </div>

                <div class="seller-list">
                    @foreach ($stores as $store)
                        <a href="{{ route('stores.show', $store) }}" class="seller-item">
                            <span class="seller-avatar">
                                <img src="{{ asset($store->logo ?: 'assets/img/products/p01.jpg') }}" alt="{{ $store->name }}">
                                @if ($store->is_official)
                                    <span class="seller-badge" title="Official Store"><i class="fa-solid fa-store"></i></span>
                                @endif
                            </span>
                            <h4 class="seller-name">{{ $store->name }}</h4>
                            <div class="seller-loc">{{ $store->location() }}</div>
                            <span class="btn-visit"><i class="fa-solid fa-store"></i> Kunjungi Toko</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ===================== YANG MUNGKIN KAMU SUKA =================== --}}
    <section class="home-section">
        <div class="container">
            <div class="section-head">
                <h2 class="section-title"><span>Yang Mungkin Kamu Suka</span></h2>
                <a href="{{ route('products.index', ['sort' => 'popular']) }}" class="title-link">Lihat Semua</a>
            </div>

            <div class="product-wrap">
                @foreach ($recommended as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </div>
    </section>

    {{-- ========================== PALING LARIS ======================== --}}
    <section class="home-section home-section-last">
        <div class="container">
            <div class="section-head">
                <h2 class="section-title"><span>Paling Laris</span></h2>
                <a href="{{ route('products.index', ['sort' => 'popular']) }}" class="title-link">Lihat Semua</a>
            </div>

            <div class="product-wrap" data-load-more-grid data-visible="6">
                @foreach ($bestsellers as $product)
                    @include('partials.product-card', ['product' => $product, 'cardHidden' => $loop->index >= 6])
                @endforeach
            </div>

            @if ($bestsellers->count() > 6)
                <div class="load-more-wrap">
                    <button type="button" class="btn-load-more" data-load-more data-step="6" data-total="{{ $bestsellers->count() }}">
                        Muat Lebih Banyak
                    </button>
                </div>
            @endif
        </div>
    </section>
@endsection
