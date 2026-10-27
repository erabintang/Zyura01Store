@extends('layouts.panel')

@section('title', ($product ? 'Edit Produk' : 'Tambah Produk') . ' | Toko SMEXPO')
@section('panel_title', $product ? 'Edit Produk' : 'Tambah Produk')
@section('panel_sidebar')
    @include('partials.seller-sidebar')
@endsection

@section('panel_content')
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-box-open me-2 text-warning"></i>{{ $product ? 'Edit: '.$product->name : 'Tambah Produk Baru' }}</h2>
            <a href="{{ route('seller.products.index') }}" class="link-all">Kembali <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="panel-body">
            <form method="POST" action="{{ $product ? route('seller.products.update', $product) : route('seller.products.store') }}"
                  enctype="multipart/form-data" novalidate>
                @csrf
                @if ($product)@method('PUT')@endif

                @include('partials.product-form-fields', [
                    'showStoreSelect' => false,
                    'imageDeleteRoute' => $product ? fn ($image) => route('seller.products.images.destroy', [$product, $image]) : null,
                ])

                <button class="btn btn-brand px-4"><i class="fa-solid fa-floppy-disk me-1"></i>{{ $product ? 'Simpan Perubahan' : 'Tambah Produk' }}</button>
            </form>
        </div>
    </div>
@endsection
