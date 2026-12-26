@extends('layouts.app')

@section('title', 'ZYURA01 Store — Makanan Lezat, Belanja Jadi Mudah!')

@section('content')
    <div class="wrap">
        <section class="hero">
            <div class="hero__grid">
                <div>
                    <span class="badge badge--brand"><i class="fa-solid fa-seedling"></i> UMKM Makanan Kabupaten Brebes</span>
                    <h1 class="mt-2">Makanan lezat,<br><em>belanja jadi mudah.</em></h1>
                    <p>
                        Satu katalog untuk produk Mitra UMKM, dijual lewat etalase Bakul Ingser terpercaya.
                        Setiap produk menampilkan harga jual, toko penjual, dan asal mitranya — tanpa yang disembunyikan.
                    </p>
                    <div class="row mt-2">
                        <a href="{{ route('catalog.index') }}" class="btn btn--lg">
                            <i class="fa-solid fa-basket-shopping"></i> Mulai belanja
                        </a>
                        <a href="{{ route('pages.join-bakul') }}" class="btn btn--lg btn--outline">
                            <i class="fa-solid fa-handshake"></i> Jadi Bakul
                        </a>
                    </div>
                    <div class="hero__stats">
                        <div><strong>{{ $etalase->count() }}+</strong><span>Produk siap kirim</span></div>
                        <div><strong>{{ $mitraList->count() }}</strong><span>Mitra UMKM aktif</span></div>
                        <div><strong>3</strong><span>Metode pembayaran</span></div>
                    </div>
                </div>

                <div class="hero__art" aria-hidden="true">
                    <svg viewBox="0 0 320 300" xmlns="http://www.w3.org/2000/svg">
                        <ellipse cx="160" cy="258" rx="118" ry="16" fill="#3E2415" opacity=".10"/>
                        <path d="M64 96h24l26 96h108" fill="none" stroke="#3E2415" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M100 108h120l-16 62H116z" fill="#3E2415"/>
                        <circle cx="130" cy="214" r="14" fill="#3E2415"/>
                        <circle cx="196" cy="214" r="14" fill="#F7941D"/>
                        <path d="M150 122l44-5-34 36 44-6" fill="none" stroke="#F7941D" stroke-width="11" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="176" y="42" width="46" height="58" rx="10" fill="#F7A83C" transform="rotate(12 199 71)"/>
                        <rect x="226" y="60" width="40" height="46" rx="7" fill="#3E2415" transform="rotate(-6 246 83)"/>
                        <path d="M28 142h56M18 166h60M36 190h42" stroke="#F7941D" stroke-width="10" stroke-linecap="round"/>
                        <circle cx="128" cy="70" r="17" fill="#FFF7EC" stroke="#3E2415" stroke-width="7"/>
                        <path d="M128 53c-12-16-30-14-30 0 0 12 18 12 30 17" fill="#FFF7EC" stroke="#3E2415" stroke-width="7" stroke-linecap="round"/>
                        <circle cx="278" cy="132" r="7" fill="#6DA544"/>
                        <circle cx="292" cy="158" r="5" fill="#F7941D"/>
                    </svg>
                </div>
            </div>
        </section>

        <section class="section">
            <div class="section-head">
                <div>
                    <h2>Kategori pilihan</h2>
                    <p>Temukan camilan, bumbu, hingga hampers khas Brebes.</p>
                </div>
                <a href="{{ route('catalog.index') }}" class="btn btn--sm btn--outline">Semua kategori</a>
            </div>
            <div class="grid grid-4">
                @foreach ($categories as $category)
                    <a href="{{ route('catalog.category', $category->slug) }}" class="card" style="padding:14px;">
                        <div class="stat__icon"><i class="fa-solid {{ $category->icon ?: 'fa-tag' }}"></i></div>
                        <div class="strong">{{ $category->name }}</div>
                        <div class="tiny muted">{{ $category->products_count }} produk</div>
                    </a>
                @endforeach
            </div>
        </section>

        @if ($etalase->isNotEmpty())
            <section class="section">
                <div class="section-head">
                    <div>
                        <h2>Siap dikirim hari ini</h2>
                        <p>Stok sudah ada di etalase Bakul — langsung checkout.</p>
                    </div>
                    <a href="{{ route('catalog.index', ['tersedia' => 1]) }}" class="btn btn--sm btn--outline">Lihat semua</a>
                </div>
                <div class="product-grid">
                    @foreach ($etalase as $item)
                        <x-product-card :product="$item->product" :etalase="$item" />
                    @endforeach
                </div>
            </section>
        @endif

        @if (($reels ?? collect())->isNotEmpty())
            <section class="section">
                <div class="section-head">
                    <div>
                        <h2><i class="fa-solid fa-clapperboard" style="color:var(--brand);margin-right:6px;"></i>Reels Bakul</h2>
                        <p>Video promosi singkat dari Bakul Ingser — lihat produknya langsung.</p>
                    </div>
                    <a href="{{ route('reels.index') }}" class="btn btn--sm btn--outline">Semua reels</a>
                </div>
                <div class="grid grid-4">
                    @foreach ($reels as $reel)
                        <a href="{{ route('reels.index') }}#reel-{{ $reel->id }}" class="reel-card" data-no-instant>
                            <video src="{{ $reel->videoUrl() }}" muted playsinline preload="metadata"></video>
                            <span class="reel-card__play"><i class="fa-solid fa-play"></i></span>
                            <span class="reel-card__body">
                                <span class="reel-card__store">{{ $reel->bakulProfile?->store_name ?? 'Bakul Ingser' }}</span>
                                <span class="reel-card__desc">{{ \Illuminate\Support\Str::limit($reel->description, 70) }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="section">
            <div class="section-head">
                <div>
                    <h2>Etalase Bakul pilihan</h2>
                    <p>Produk Mitra UMKM Brebes yang dijual lewat toko Bakul Ingser.</p>
                </div>
            </div>
            <div class="product-grid">
                @foreach ($featured as $item)
                    <x-product-card :product="$item->product" :etalase="$item" />
                @endforeach
            </div>
        </section>

        <section class="section">
            <div class="card">
                <div class="card__body">
                    <div class="grid grid-4">
                        <div>
                            <div class="stat__icon"><i class="fa-solid fa-magnifying-glass"></i></div>
                            <h3>1. Cari produk</h3>
                            <p class="small muted mb-0">Filter kategori, mitra, harga, dan stok siap kirim.</p>
                        </div>
                        <div>
                            <div class="stat__icon"><i class="fa-solid fa-store"></i></div>
                            <h3>2. Pilih toko Bakul</h3>
                            <p class="small muted mb-0">Harga dan toko penjual terlihat transparan di setiap produk.</p>
                        </div>
                        <div>
                            <div class="stat__icon"><i class="fa-solid fa-money-check-dollar"></i></div>
                            <h3>3. Bayar & konfirmasi</h3>
                            <p class="small muted mb-0">Transfer bank, QRIS otomatis, atau VA e-wallet lalu unggah bukti.</p>
                        </div>
                        <div>
                            <div class="stat__icon"><i class="fa-solid fa-truck-fast"></i></div>
                            <h3>4. Pantau pengiriman</h3>
                            <p class="small muted mb-0">Setiap perubahan status dikirim ke email dan notifikasi akun.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @if ($mitraList->isNotEmpty())
            <section class="section">
                <div class="section-head">
                    <div>
                        <h2>Mitra UMKM</h2>
                        <p>Produsen lokal yang memasok produk untuk para Bakul.</p>
                    </div>
                </div>
                <div class="grid grid-3">
                    @foreach ($mitraList as $mitra)
                        <a href="{{ route('storefront.mitra', $mitra->slug) }}" class="list-item">
                            <span class="avatar">{{ initials($mitra->business_name) }}</span>
                            <span class="grow">
                                <span class="strong" style="display:block;">{{ $mitra->business_name }}</span>
                                <span class="tiny muted">{{ $mitra->city ?: 'Kabupaten Brebes' }} · {{ $mitra->products_count }} produk</span>
                            </span>
                            <i class="fa-solid fa-chevron-right muted"></i>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="section">
            <div class="card" style="background:linear-gradient(120deg,#3E2415,#5A3419);color:#F6E4CE;border:0;">
                <div class="card__body row row--between">
                    <div>
                        <h2 style="color:#fff;">Punya produk makanan? Bawa Bakul sendiri.</h2>
                        <p class="mb-0" style="color:#E2C9AD;max-width:60ch;">
                            Mitra UMKM bisa mengundang Bakul, mengatur opsi harga, dan memantau setoran dari satu dashboard.
                        </p>
                    </div>
                    <a href="{{ route('register') }}" class="btn btn--lg">
                        <i class="fa-solid fa-user-plus"></i> Daftar sekarang
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection
