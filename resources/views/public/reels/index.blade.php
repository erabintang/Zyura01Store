@extends('layouts.reels')

@section('title', 'Reels Bakul — ZYURA01 Store')

@section('content')
    <header class="reels-top">
        <a href="{{ route('home') }}" class="reels-top__brand" data-no-instant>
            <i class="fa-solid fa-chevron-left"></i>
            <span>Reels Bakul</span>
        </a>
        <div class="reels-top__actions">
            <a href="{{ route('catalog.index') }}" class="reels-top__link"><i class="fa-solid fa-store"></i> <span>Katalog</span></a>
            @auth
                @if (auth()->user()->isBakul())
                    <a href="{{ route('bakul.reels.create') }}" class="reels-top__link"><i class="fa-solid fa-plus"></i> <span>Buat Reels</span></a>
                @endif
            @endauth
        </div>
    </header>

    @if ($reels->isEmpty())
        <div class="reels-empty">
            <i class="fa-solid fa-clapperboard"></i>
            <h1>Belum ada reels promosi</h1>
            <p>Bakul Ingser belum mengunggah video promosi. Yuk lihat produk UMKM Brebes di katalog.</p>
            <a href="{{ route('catalog.index') }}" class="btn btn--lg">Buka katalog</a>
        </div>
    @else
        <div class="reels-feed" data-reels-feed>
            @foreach ($reels as $reel)
                @php
                    $store = $reel->bakulProfile;
                    $products = $reel->resellerProducts;
                @endphp
                <article class="reel" id="reel-{{ $reel->id }}" data-reel>
                    <video class="reel__video"
                           data-reel-video
                           src="{{ $reel->videoUrl() }}"
                           playsinline
                           loop
                           muted
                           preload="{{ $loop->first ? 'auto' : 'metadata' }}"></video>

                    <button type="button" class="reel__tap" data-reel-tap aria-label="Putar atau jeda video"></button>

                    <div class="reel__hint" data-reel-mute-hint>
                        <i class="fa-solid fa-volume-xmark"></i> Ketuk tombol suara untuk menyalakan suara
                    </div>

                    <div class="reel__side">
                        <button type="button" class="reel__circle" data-reel-mute aria-label="Nyalakan suara" title="Nyalakan suara">
                            <i class="fa-solid fa-volume-xmark"></i>
                        </button>
                        <a href="{{ route('storefront.bakul', $store->slug) }}" class="reel__circle" title="Kunjungi toko" aria-label="Kunjungi toko {{ $store->store_name }}">
                            <i class="fa-solid fa-store"></i>
                        </a>
                        @if ($store)
                            <a href="{{ route('catalog.index', ['q' => $store->store_name]) }}" class="reel__circle" title="Cari produk toko" aria-label="Cari produk toko">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </a>
                        @endif
                    </div>

                    <div class="reel__overlay">
                        <div class="reel__store">
                            @if ($store?->logo)
                                <img src="{{ $store->logoUrl() }}" alt="{{ $store->store_name }}" class="reel__avatar">
                            @else
                                <span class="reel__avatar reel__avatar--initial">{{ initials($store?->store_name ?? 'Bakul') }}</span>
                            @endif
                            <div class="grow">
                                <a href="{{ $store ? route('storefront.bakul', $store->slug) : '#' }}" class="reel__store-name">{{ $store?->store_name ?? 'Bakul Ingser' }}</a>
                                <div class="reel__store-meta">
                                    <i class="fa-solid fa-location-dot"></i> {{ $store?->city ?: 'Kabupaten Brebes' }}
                                    <span class="badge badge--brand" style="margin-left:6px;">Bakul Ingser</span>
                                </div>
                            </div>
                        </div>

                        <p class="reel__desc">{{ $reel->description }}</p>

                        @if ($products->isNotEmpty())
                            <div class="reel__products" aria-label="Produk yang ditandai">
                                @foreach ($products as $rp)
                                    @continue(! $rp->product)
                                    <a href="{{ route('catalog.show', $rp->product->slug) }}" class="reel__product">
                                        <img src="{{ $rp->product->imageUrl() }}" alt="{{ $rp->product->name }}">
                                        <span class="reel__product-info">
                                            <span class="reel__product-name">{{ $rp->product->name }}</span>
                                            <span class="reel__product-price">{{ rupiah($rp->sellPrice()) }}</span>
                                        </span>
                                        <i class="fa-solid fa-chevron-right"></i>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach

            @if ($reels->hasMorePages())
                <div class="reel reel--more">
                    <div class="center">
                        <h2 style="color:#fff;">Masih banyak reels lain</h2>
                        <p style="color:#d9c9b9;">Lihat promosi Bakul berikutnya.</p>
                        <a href="{{ $reels->nextPageUrl() }}" class="btn btn--lg" data-no-instant>Muat reels berikutnya</a>
                    </div>
                </div>
            @endif
        </div>
    @endif
@endsection
