@props(['product', 'etalase' => null])

@php
    // Penjual yang ditampilkan adalah Bakul yang benar-benar menjual produk ini.
    $etalaseItem = $etalase ?? $product->resellerProducts->sortBy(fn ($row) => $row->sellPrice())->first();
    $price = $etalaseItem ? $etalaseItem->sellPrice() : (float) ($product->harga_etalase ?? $product->lowestSellPrice());
    $bakul = $etalaseItem?->partnership?->bakulUser?->bakulProfile;
    $mitra = $product->umkmProfile?->business_name;
@endphp

<article class="pcard">
    <a class="pcard__media" href="{{ route('catalog.show', $product->slug) }}" aria-label="{{ $product->name }}">
        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" width="400" height="400">
        @if ($product->is_featured)
            <span class="pcard__flag">Unggulan</span>
        @endif
    </a>

    <div class="pcard__body">
        <a class="pcard__name" href="{{ route('catalog.show', $product->slug) }}">{{ $product->name }}</a>
        <div class="pcard__meta">
            <span>{{ $product->category?->name }}</span>
            @if ($product->rating)
                <span>·</span>
                <span><i class="fa-solid fa-star" style="color:var(--brand)"></i> {{ number_format((float) $product->rating, 1) }}</span>
            @endif
        </div>
        <div class="pcard__price">{{ $price > 0 ? rupiah($price) : 'Harga di toko' }}</div>

        <div class="pcard__seller">
            <i class="fa-solid fa-store"></i>
            @if ($bakul)
                <a href="{{ route('storefront.bakul', $bakul->slug) }}"><b>{{ $bakul->store_name }}</b></a>
            @else
                <span>Belum ada Bakul yang menjual</span>
            @endif
        </div>
        <div class="pcard__seller">
            <i class="fa-solid fa-industry"></i>
            <span>Mitra: <b>{{ $mitra ?? 'UMKM Brebes' }}</b></span>
        </div>

        <div class="pcard__foot">
            @if ($etalase && $etalase->stock_available > 0)
                <form method="POST" action="{{ route('cart.store', $etalase->id) }}" data-async>
                    @csrf
                    <input type="hidden" name="quantity" value="1">
                    <button class="btn btn--sm btn--block" type="submit">
                        <i class="fa-solid fa-basket-shopping"></i> Tambah
                    </button>
                </form>
            @else
                <a class="btn btn--sm btn--outline btn--block" href="{{ route('catalog.show', $product->slug) }}">
                    Pilih toko
                </a>
            @endif
        </div>
    </div>
</article>
