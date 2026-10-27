@extends('layouts.app')

@php
    $images = $product->images;
    $firstImage = optional($images->first())->path ?? 'assets/img/products/p01.jpg';
    $wishlisted = in_array($product->id, $wishlistIds ?? [], true);
    $ratingCount = array_sum($ratingBreakdown ?? []);
@endphp

@section('title', $product->name.' | SMEXPO')
@section('meta_description', Str::limit(strip_tags($product->description ?? $product->name), 155))

@section('content')
    <div class="container">
        <nav class="crumbs" aria-label="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <i class="fa-solid fa-chevron-right"></i>
            <a href="{{ route('products.index') }}">Produk</a>
            @if ($product->category?->parent)
                <i class="fa-solid fa-chevron-right"></i>
                <a href="{{ route('products.index', ['category' => $product->category->parent->slug]) }}">{{ $product->category->parent->name }}</a>
            @endif
            @if ($product->category)
                <i class="fa-solid fa-chevron-right"></i>
                <a href="{{ route('products.index', ['sub' => $product->category->slug]) }}">{{ $product->category->name }}</a>
            @endif
        </nav>

        <div class="row g-3 g-lg-4 mt-0">
            {{-- ======================= GALERI ======================= --}}
            <div class="col-lg-4">
                <div class="pd-gallery-main">
                    <img src="{{ asset($firstImage) }}" alt="{{ $product->name }}" data-gallery-main>
                </div>
                @if ($images->count() > 1)
                    <div class="pd-thumbs">
                        @foreach ($images as $image)
                            <button type="button" class="pd-thumb {{ $loop->first ? 'active' : '' }}"
                                    data-gallery-thumb="{{ asset($image->path) }}" aria-label="Foto {{ $loop->iteration }}">
                                <img src="{{ asset($image->path) }}" alt="{{ $product->name }} foto {{ $loop->iteration }}">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ======================= INFORMASI ==================== --}}
            <div class="col-lg-5">
                <h1 class="pd-title">{{ $product->name }}</h1>

                <div class="pd-meta-row">
                    <span>
                        <i class="fa-solid fa-star" style="color:#f0a500"></i>
                        <strong>{{ number_format((float) $product->rating, 1) }}</strong>
                        ({{ number_format($product->review_count, 0, ',', '.') }} ulasan)
                    </span>
                    <span class="sep">|</span>
                    <span>Terjual <strong>{{ number_format($product->sold_count, 0, ',', '.') }}</strong></span>
                    <span class="sep">|</span>
                    <span><i class="fa-solid fa-truck" style="color:var(--blue-truck)"></i> {{ $product->store?->location() }}</span>
                </div>

                <div class="d-flex align-items-baseline gap-2 flex-wrap mt-1">
                    <span class="pd-price">{{ $product->priceLabel() }}</span>
                    @if ($product->hasDiscount())
                        <span class="pd-old">{{ rupiah($product->price) }}</span>
                        <span class="pd-discount">-{{ $product->discountPercent() }}%</span>
                    @endif
                </div>

                <div class="divider"></div>

                <table class="spec-table mb-3">
                    <tr>
                        <td>Kondisi</td>
                        <td><strong>{{ $product->condition === 'new' ? 'Baru' : ucfirst($product->condition) }}</strong></td>
                    </tr>
                    <tr>
                        <td>Stok</td>
                        <td><strong>{{ number_format($product->stock, 0, ',', '.') }}</strong> tersedia</td>
                    </tr>
                    <tr>
                        <td>Berat</td>
                        <td>{{ number_format($product->weight, 0, ',', '.') }} gram</td>
                    </tr>
                    <tr>
                        <td>Minimal order</td>
                        <td>{{ $product->min_order }} pcs</td>
                    </tr>
                    <tr>
                        <td>Kategori</td>
                        <td>
                            @if ($product->category?->parent)
                                <a href="{{ route('products.index', ['category' => $product->category->parent->slug]) }}" class="link-all">{{ $product->category->parent->name }}</a>
                                <span class="text-muted-sm">/ {{ $product->category->name }}</span>
                            @else
                                {{ $product->category?->name ?? '-' }}
                            @endif
                        </td>
                    </tr>
                </table>

                <div class="pd-seller mb-3">
                    <img src="{{ asset($product->store?->logo ?: 'assets/img/products/p01.jpg') }}" alt="{{ $product->store?->name }}">
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('stores.show', $product->store) }}" class="fw-bold" style="font-size:13px;">{{ $product->store?->name }}</a>
                            @if ($product->store?->is_official)
                                <span class="official-pill"><i class="fa-solid fa-circle-check"></i> Official</span>
                            @endif
                        </div>
                        <div class="product-loc mt-0">
                            <i class="fa-solid fa-location-dot"></i> {{ $product->store?->location() }}
                        </div>
                    </div>
                    <a href="{{ route('stores.show', $product->store) }}" class="btn btn-ghost btn-sm">Kunjungi Toko</a>
                </div>

                @if ($product->description)
                    <h2 class="section-title mb-2" style="font-size:15px;">Deskripsi Produk</h2>
                    <div class="prose">{{ $product->description }}</div>
                @endif
            </div>

            {{-- ======================= BUY BOX ====================== --}}
            <div class="col-lg-3">
                <div class="pd-buybox">
                    <div class="text-muted-sm mb-1">Atur jumlah</div>
                    <form method="POST" action="{{ route('cart.store', $product) }}">
                        @csrf
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <div class="qty" data-qty>
                                <button type="button" data-qty-dec aria-label="Kurangi">−</button>
                                <input type="number" name="quantity" value="1" min="1" max="{{ max($product->stock, 1) }}" aria-label="Jumlah">
                                <button type="button" data-qty-inc aria-label="Tambah">+</button>
                            </div>
                            <span class="text-muted-sm">Stok <strong>{{ $product->stock }}</strong></span>
                        </div>

                        <div class="summary-line">
                            <span>Subtotal</span>
                            <strong style="color:var(--navy)">{{ $product->priceLabel() }}</strong>
                        </div>

                        <button type="submit" class="btn btn-ghost w-100 mb-2" @disabled($product->stock < 1)>
                            <i class="fa-solid fa-cart-plus me-1"></i> Masuk Keranjang
                        </button>
                        <button type="submit" name="buy_now" value="1" class="btn btn-brand w-100" @disabled($product->stock < 1)>
                            Beli Sekarang
                        </button>
                    </form>

                    <div class="d-flex gap-2 mt-2">
                        @auth
                            <form method="POST" action="{{ route('account.wishlist.toggle', $product) }}" class="flex-fill">
                                @csrf
                                <button class="btn btn-ghost w-100 btn-sm" type="submit">
                                    <i class="{{ $wishlisted ? 'fa-solid' : 'fa-regular' }} fa-heart me-1" style="color:var(--danger)"></i>
                                    {{ $wishlisted ? 'Tersimpan' : 'Wishlist' }}
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-ghost w-100 btn-sm flex-fill">
                                <i class="fa-regular fa-heart me-1"></i> Wishlist
                            </a>
                        @endauth
                    </div>

                    <div class="mt-3 pt-3" style="border-top:1px dashed var(--line);">
                        <div class="text-muted-sm mb-2"><i class="fa-solid fa-shield-halved me-1" style="color:var(--gold)"></i> Transaksi aman &amp; terpercaya</div>
                        <div class="text-muted-sm mb-1"><i class="fa-solid fa-truck me-1" style="color:var(--blue-truck)"></i> Dikirim dari {{ $product->store?->location() }}</div>
                        <div class="text-muted-sm"><i class="fa-solid fa-box me-1" style="color:var(--gold)"></i> Dikemas aman oleh penjual</div>
                    </div>

                    @auth
                        <form method="POST" action="{{ route('chat.start', $product->store) }}" class="mt-3">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <input type="hidden" name="message" value="Halo, saya ingin bertanya tentang produk {{ $product->name }}.">
                            <button type="submit" class="btn btn-outline-navy w-100 btn-sm">
                                <i class="fa-regular fa-comments me-1"></i> Hubungi Penjual
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline-navy w-100 btn-sm mt-3">
                            <i class="fa-regular fa-comments me-1"></i> Hubungi Penjual
                        </a>
                    @endauth
                </div>
            </div>
        </div>

        {{-- ======================= ULASAN & DISKUSI ================= --}}
        <div class="row mt-4">
            <div class="col-lg-9">
                <div class="panel">
                    <div class="panel-head pb-0" style="border-bottom:0;">
                        <ul class="nav nav-tabs border-0" role="tablist" style="gap:4px;">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-ulasan" type="button" role="tab"
                                        style="font-size:13px;font-weight:700;border:0;border-bottom:2px solid var(--gold);color:var(--navy);background:transparent;padding:8px 10px;">
                                    Ulasan Produk ({{ $product->review_count }})
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-diskusi" type="button" role="tab"
                                        style="font-size:13px;font-weight:600;border:0;color:#7b8794;background:transparent;padding:8px 10px;">
                                    Diskusi
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="panel-body tab-content">
                        <div class="tab-pane fade show active" id="tab-ulasan" role="tabpanel">
                            <div class="rating-summary mb-3">
                                <div class="text-center">
                                    <div class="rating-big">{{ number_format((float) $product->rating, 1) }}</div>
                                    <div style="color:#f0a500;font-size:12px;">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <i class="fa-{{ $i <= round((float) $product->rating) ? 'solid' : 'regular' }} fa-star"></i>
                                        @endfor
                                    </div>
                                    <div class="text-muted-sm mt-1">{{ $ratingCount }} ulasan</div>
                                </div>
                                <div class="rating-bars">
                                    @foreach ($ratingBreakdown as $star => $total)
                                        <div class="rating-bar">
                                            <span>{{ $star }} <i class="fa-solid fa-star" style="font-size:8px;color:#f0a500"></i></span>
                                            <div class="bar"><span style="width:{{ $ratingCount > 0 ? ($total / $ratingCount) * 100 : 0 }}%"></span></div>
                                            <span>{{ $total }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            @forelse ($reviews as $review)
                                <div class="review-item">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <img src="{{ $review->user?->avatarUrl() }}" alt="{{ $review->user?->name }}" class="avatar-sm">
                                        <div>
                                            <strong style="font-size:12.5px;">{{ $review->user?->name }}</strong>
                                            <div style="color:#f0a500;font-size:10px;">
                                                @for ($i = 1; $i <= 5; $i++)
                                                    <i class="fa-{{ $i <= $review->rating ? 'solid' : 'regular' }} fa-star"></i>
                                                @endfor
                                                <span class="text-muted-sm ms-1">{{ tanggal_id($review->created_at) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="mb-2" style="font-size:12.5px;color:#3c4653;">{{ $review->comment }}</p>
                                    @if ($review->reply)
                                        <div style="background:#f8f9fa;border-radius:8px;padding:8px 10px;font-size:11.5px;">
                                            <strong style="color:var(--gold)"><i class="fa-solid fa-store me-1"></i> Balasan Penjual:</strong>
                                            {{ $review->reply }}
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="empty-state py-4">
                                    <div class="icon"><i class="fa-regular fa-star"></i></div>
                                    <h4>Belum ada ulasan</h4>
                                    <p>Jadilah pembeli pertama yang memberikan ulasan produk ini.</p>
                                </div>
                            @endforelse
                        </div>

                        <div class="tab-pane fade" id="tab-diskusi" role="tabpanel">
                            <p class="text-muted-sm mb-2">Tanyakan stok, ukuran, atau kustomisasi langsung kepada penjual.</p>
                            <form method="POST" action="{{ route('chat.start', $product->store) }}">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <textarea name="message" rows="3" class="form-control mb-2"
                                          placeholder="Tulis pertanyaan Anda untuk {{ $product->store?->name }}…" required maxlength="1000">{{ $question }}</textarea>
                                <button class="btn btn-navy btn-sm" type="submit"><i class="fa-regular fa-paper-plane me-1"></i> Kirim Pertanyaan</button>
                                @guest
                                    <span class="text-muted-sm ms-2">Anda akan diminta masuk terlebih dahulu.</span>
                                @endguest
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ======================= PRODUK SERUPA ===================== --}}
        @if ($related->isNotEmpty())
            <section class="section">
                <div class="section-head">
                    <div>
                        <h2 class="section-title">Produk Serupa</h2>
                        <p class="section-sub">Dari kategori {{ $product->category?->name }}</p>
                    </div>
                    <a href="{{ route('products.index', ['sub' => $product->category?->slug]) }}" class="link-all">Lihat Semua <i class="fa-solid fa-chevron-right"></i></a>
                </div>
                <div class="hscroll-wrap" data-hscroll>
                    <button type="button" class="hscroll-arrow prev" aria-label="Sebelumnya"><i class="fa-solid fa-chevron-left"></i></button>
                    <div class="hscroll">
                        @foreach ($related as $item)
                            @include('partials.product-card', ['product' => $item])
                        @endforeach
                    </div>
                    <button type="button" class="hscroll-arrow next" aria-label="Berikutnya"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
            </section>
        @endif
    </div>
@endsection
