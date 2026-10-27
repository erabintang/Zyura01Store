@extends('layouts.account')

@section('title', 'Wishlist | SMEXPO')
@section('account_title', 'Wishlist')

@section('account_content')
    <div class="panel mb-3">
        <div class="panel-head">
            <h2 class="panel-title">Wishlist Saya</h2>
            <span class="text-muted-sm">{{ $items->total() }} produk disimpan</span>
        </div>
    </div>

    @if ($items->isEmpty())
        <div class="panel">
            <div class="empty-state">
                <div class="icon"><i class="fa-regular fa-heart"></i></div>
                <h4>Wishlist masih kosong</h4>
                <p>Simpan produk favorit agar mudah ditemukan kembali.</p>
                <a href="{{ route('products.index') }}" class="btn btn-brand btn-sm">Jelajahi Produk</a>
            </div>
        </div>
    @else
        <div class="product-grid cols-4 mb-3">
            @foreach ($items as $item)
                @if ($item->product)
                    @include('partials.product-card', ['product' => $item->product])
                @endif
            @endforeach
        </div>
        {{ $items->links() }}
    @endif
@endsection
