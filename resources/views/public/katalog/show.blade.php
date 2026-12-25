@extends('layouts.app')

@section('title', $product->name . ' — ZYURA01 Store')
@section('meta_description', $product->short_description ?: Str::limit(strip_tags($product->description), 150))

@section('content')
    <div class="wrap page">
        <nav class="tiny muted mb-2" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Beranda</a> /
            <a href="{{ route('catalog.index') }}">Katalog</a> /
            @if ($product->category)
                <a href="{{ route('catalog.category', $product->category->slug) }}">{{ $product->category->name }}</a> /
            @endif
            <span>{{ Str::limit($product->name, 40) }}</span>
        </nav>

        <div class="grid-side">
            <div>
                <div class="card">
                    <div class="card__body">
                        <div class="grid pdp-grid">
                            <div>
                                @php($primary = $product->primaryImage())
                                <img data-gallery-main
                                     src="{{ $primary ? $primary->url() : $product->imageUrl() }}"
                                     alt="{{ $product->name }}"
                                     style="border-radius:14px;border:1px solid var(--line);aspect-ratio:1/1;object-fit:cover;width:100%;">
                                @if ($product->images->count() > 1)
                                    <div class="row mt-1" style="gap:6px;">
                                        @foreach ($product->images as $image)
                                            @php($src = $image->url())
                                            <button type="button" class="btn btn--xs btn--outline {{ $loop->first ? 'active' : '' }}"
                                                    data-gallery-thumb="{{ $src }}" style="padding:2px;">
                                                <img src="{{ $src }}" alt="Foto {{ $loop->iteration }}" style="width:54px;height:54px;object-fit:cover;border-radius:7px;">
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div>
                                <span class="badge badge--brand">{{ $product->category?->name ?? 'Produk UMKM' }}</span>
                                <h1 style="font-size:1.6rem;margin:10px 0 6px;">{{ $product->name }}</h1>

                                <div class="row small muted mb-2">
                                    <span><i class="fa-solid fa-star" style="color:var(--brand)"></i> {{ number_format((float) $avgRating, 1) }}</span>
                                    <span>· {{ $product->sold_count }} terjual</span>
                                    <span>· {{ $product->reviews->count() }} ulasan</span>
                                </div>

                                <div class="money-box mb-2">
                                    <div class="tiny muted">Harga di etalase Bakul mulai</div>
                                    <div class="money-row total">
                                        <span>Harga jual</span>
                                        @php($hargaMulai = (float) ($etalase->min(fn ($row) => $row->sellPrice()) ?: $product->lowestSellPrice()))
                                        <span>{{ $hargaMulai > 0 ? rupiah($hargaMulai) : 'Belum tersedia' }}</span>
                                    </div>
                                    <div class="tiny muted">
                                        Harga dasar disimpan internal dan tidak ditampilkan ke pembeli.
                                    </div>
                                </div>

                                <div class="stack-sm mb-2">
                                    <div class="row small">
                                        <i class="fa-solid fa-store muted"></i>
                                        <span>Dijual oleh: <strong>{{ $etalase->first()?->partnership?->bakulUser?->bakulProfile?->store_name ?? 'Bakul Ingser' }}</strong></span>
                                    </div>
                                    <div class="row small">
                                        <i class="fa-solid fa-industry muted"></i>
                                        <span>Berasal dari Mitra:
                                            @if ($product->umkmProfile)
                                                <a href="{{ route('storefront.mitra', $product->umkmProfile->slug) }}" style="color:var(--brand-700);font-weight:700;">
                                                    {{ $product->umkmProfile->business_name }}
                                                </a>
                                            @else
                                                UMKM Brebes
                                            @endif
                                        </span>
                                    </div>
                                    <div class="row small">
                                        <i class="fa-solid fa-weight-hanging muted"></i>
                                        <span>{{ $product->weight }} gram · min. order {{ $product->min_order }}</span>
                                    </div>
                                </div>

                                @if ($product->tagsArray())
                                    <div class="row mb-2">
                                        @foreach ($product->tagsArray() as $tag)
                                            <span class="pill">#{{ $tag }}</span>
                                        @endforeach
                                    </div>
                                @endif

                                @auth
                                    <button class="btn btn--sm btn--outline" data-wishlist="{{ route('buyer.wishlist.toggle', $product->slug) }}">
                                        <i class="fa-regular fa-heart"></i> Simpan ke wishlist
                                    </button>
                                @endauth
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card__head"><h2>Pilih toko Bakul</h2><span class="tiny muted">{{ $etalase->count() }} toko</span></div>
                    <div class="card__body">
                        @if ($etalase->isEmpty())
                            <x-empty title="Belum ada etalase aktif" text="Produk ini belum dibuka oleh Bakul mana pun. Coba produk lain atau hubungi Mitra." icon="fa-store-slash" />
                        @else
                            <div class="panel-list">
                                @foreach ($etalase as $item)
                                    <div class="list-item">
                                        <span class="avatar">{{ initials($item->partnership?->bakulUser?->bakulProfile?->store_name) }}</span>
                                        <div class="grow">
                                            <a class="strong" href="{{ route('storefront.bakul', $item->partnership?->bakulUser?->bakulProfile?->slug) }}">
                                                {{ $item->partnership?->bakulUser?->bakulProfile?->store_name }}
                                            </a>
                                            <div class="tiny muted">
                                                {{ $item->partnership?->bakulUser?->bakulProfile?->city ?: 'Kabupaten Brebes' }}
                                                · stok {{ $item->stock_available }}
                                                · opsi {{ $item->priceOption?->label ?? 'Harga' }}
                                            </div>
                                        </div>
                                        <div class="right">
                                            <div class="strong" style="color:var(--brand-700);">{{ rupiah($item->sellPrice()) }}</div>
                                            <form method="POST" action="{{ route('cart.store', $item->id) }}" data-async class="mt-1">
                                                @csrf
                                                <input type="hidden" name="quantity" value="1">
                                                <button class="btn btn--sm" type="submit"><i class="fa-solid fa-basket-shopping"></i> Tambah</button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card__head"><h2>Deskripsi produk</h2></div>
                    <div class="card__body prose">
                        {!! html_clean($product->description) ?: '<p class="muted">Belum ada deskripsi.</p>' !!}
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card__head"><h2>Ulasan pembeli</h2><span class="tiny muted">{{ $product->review_count }} ulasan</span></div>
                    <div class="card__body">
                        @forelse ($reviews as $review)
                            <div class="list-item mb-1">
                                <span class="avatar">{{ initials($review->user?->name) }}</span>
                                <div class="grow">
                                    <strong class="small">{{ $review->user?->name }}</strong>
                                    <div class="tiny" style="color:var(--brand)">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <i class="fa-{{ $i <= $review->rating ? 'solid' : 'regular' }} fa-star"></i>
                                        @endfor
                                    </div>
                                    <div class="small muted">{{ $review->comment }}</div>
                                </div>
                            </div>
                        @empty
                            <p class="small muted mb-0">Belum ada ulasan. Jadi yang pertama setelah pesanan selesai!</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <aside>
                <div class="card">
                    <div class="card__head"><h2 style="font-size:1rem;">Rekomendasi serupa</h2></div>
                    <div class="card__body">
                        <div class="stack">
                            @foreach ($rekomendasi as $item)
                                <a class="list-item" href="{{ route('catalog.show', $item->slug) }}">
                                    <img class="thumb" src="{{ $item->imageUrl() }}" alt="{{ $item->name }}" loading="lazy">
                                    <span class="grow">
                                        <span class="small strong truncate" style="display:block;">{{ $item->name }}</span>
                                        <span class="tiny muted">{{ $item->lowestSellPrice() > 0 ? rupiah($item->lowestSellPrice()) : 'Cek di toko' }}</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card__body">
                        <h3 style="font-size:1rem;">Belanja aman</h3>
                        <div class="stack-sm small muted">
                            <div><i class="fa-solid fa-shield-halved" style="color:var(--green)"></i> Pembayaran diverifikasi toko sebelum diproses.</div>
                            <div><i class="fa-solid fa-envelope" style="color:var(--brand)"></i> Notifikasi status lewat email.</div>
                            <div><i class="fa-solid fa-rotate-left" style="color:var(--blue)"></i> Bisa batalkan sebelum pesanan diproses.</div>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
