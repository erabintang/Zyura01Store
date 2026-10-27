@php
    /** @var \App\Models\Product $product */
    $image = $product->relationLoaded('images')
        ? optional($product->images->first())->path
        : null;
    $image = $image ?: $product->imageUrl();
    $wishlisted = in_array($product->id, $wishlistIds ?? [], true);
    $hidden = $cardHidden ?? false;
@endphp

<article class="product-card {{ $hidden ? 'is-hidden' : '' }}">
    <a href="{{ route('products.show', $product) }}" class="product-link">
        <span class="product-img">
            <img src="{{ asset($image) }}" alt="{{ $product->name }}" loading="lazy">
        </span>

        <h3 class="product-title">{{ $product->name }}</h3>

        <div class="product-price">
            <span class="price-now">{{ $product->priceLabel() }}</span>
            @if ($product->hasDiscount())
                <span class="price-old">{{ rupiah($product->price) }}</span>
                <span class="price-off">-{{ $product->discountPercent() }}%</span>
            @endif
        </div>

        <div class="product-attr">
            <span class="product-rating"><i class="fa-solid fa-star"></i> {{ number_format((float) $product->rating, 1) }}</span>
            <span class="product-dash">|</span>
            <span class="product-sold">Terjual {{ number_format($product->sold_count, 0, ',', '.') }}</span>
        </div>

        <div class="product-origin">
            <i class="fa-solid fa-truck"></i>
            <span>{{ $product->store?->location() ?? 'Indonesia' }}</span>
        </div>
    </a>

    @auth
        <form method="POST" action="{{ route('account.wishlist.toggle', $product) }}" class="wish-form">
            @csrf
            <button type="submit" class="wish-btn {{ $wishlisted ? 'active' : '' }}"
                    aria-label="{{ $wishlisted ? 'Hapus dari wishlist' : 'Tambah ke wishlist' }}">
                <i class="{{ $wishlisted ? 'fa-solid' : 'fa-regular' }} fa-heart"></i>
            </button>
        </form>
    @else
        <a href="{{ route('login') }}" class="wish-btn" aria-label="Masuk untuk menyimpan wishlist">
            <i class="fa-regular fa-heart"></i>
        </a>
    @endauth
</article>
