@extends('layouts.panel')

@section('title', 'Wishlist')
@section('heading', 'Wishlist Saya')

@section('content')
    @if ($items->isEmpty())
        <x-empty title="Wishlist masih kosong" text="Simpan produk favorit agar mudah ditemukan lagi." icon="fa-heart" :action="route('catalog.index')" action-label="Jelajahi katalog" />
    @else
        <div class="product-grid">
            @foreach ($items as $wishlist)
                @if ($wishlist->product)
                    <x-product-card :product="$wishlist->product" />
                @endif
            @endforeach
        </div>

        {{ $items->links() }}
    @endif
@endsection
