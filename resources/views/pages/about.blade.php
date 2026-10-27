@extends('layouts.app')

@section('title', 'Tentang SMEXPO | Marketplace UMKM Binaan Pertamina')

@section('content')
    <div class="container">
        <nav class="crumbs" aria-label="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Tentang SMEXPO</span>
        </nav>

        <div class="seller-hero mb-4">
            <span class="badge-gold">TENTANG KAMI</span>
            <h1>Marketplace UMKM Binaan Pertamina</h1>
            <p>SMEXPO menghubungkan perajin, produsen rumahan, dan pelaku usaha binaan Pertamina dengan pembeli di seluruh Indonesia — satu etalase digital untuk produk asli Nusantara.</p>
            <a href="{{ route('products.index') }}" class="btn btn-brand mt-3">Jelajahi Produk</a>
        </div>

        <div class="row g-3 g-lg-4 mb-4">
            <div class="col-lg-7">
                <div class="panel h-100">
                    <div class="panel-body">
                        <h2 class="section-title mb-2">Mendukung UMKM, Menghadirkan Produk Terbaik</h2>
                        <p style="font-size:13px;line-height:1.8;color:#3c4653;">
                            SMEXPO dibangun sebagai kanal pemasaran digital bagi UMKM binaan Pertamina. Setiap toko
                            dikurasi agar pembeli mendapatkan produk berkualitas: wastra, kudapan, kriya, perawatan tubuh,
                            hingga hampers untuk momen istimewa.
                        </p>
                        <p style="font-size:13px;line-height:1.8;color:#3c4653;">
                            Kami percaya bahwa digitalisasi bukan sekadar berjualan online. Dengan membuka toko gratis,
                            pelaku usaha dapat menjangkau pasar lebih luas, mengelola pesanan, dan berbicara langsung
                            dengan pembeli melalui fitur chat.
                        </p>

                        <div class="row g-2 mt-2">
                            <div class="col-4">
                                <div style="background:#fdf5e4;border-radius:10px;padding:12px;text-align:center;">
                                    <div style="font-size:20px;font-weight:800;color:var(--navy);">6</div>
                                    <div class="text-muted-sm">Kategori utama</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div style="background:#fdf5e4;border-radius:10px;padding:12px;text-align:center;">
                                    <div style="font-size:20px;font-weight:800;color:var(--navy);">21</div>
                                    <div class="text-muted-sm">Provinsi</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div style="background:#fdf5e4;border-radius:10px;padding:12px;text-align:center;">
                                    <div style="font-size:20px;font-weight:800;color:var(--navy);">4</div>
                                    <div class="text-muted-sm">Pilihan kurir</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="panel h-100">
                    <div class="panel-body">
                        <h2 class="section-title mb-2">Nilai yang Kami Bawa</h2>
                        <div class="benefit">
                            <i class="fa-solid fa-hand-holding-heart"></i>
                            <div><strong>Pemberdayaan</strong><span>Setiap transaksi mendukung penghasilan pelaku UMKM.</span></div>
                        </div>
                        <div class="benefit">
                            <i class="fa-solid fa-certificate"></i>
                            <div><strong>Kurasi</strong><span>Produk diseleksi dan berasal dari toko terverifikasi.</span></div>
                        </div>
                        <div class="benefit">
                            <i class="fa-solid fa-seedling"></i>
                            <div><strong>Keaslian</strong><span>Bahan baku lokal dengan cerita dari daerah asalnya.</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-body text-center py-4">
                <h2 class="section-title mb-1">Punya produk unggulan?</h2>
                <p class="page-desc mb-3">Buka toko gratis dan mulai berjualan di SMEXPO hari ini.</p>
                <a href="{{ route('seller.create') }}" class="btn btn-brand">Daftar Toko Gratis</a>
            </div>
        </div>
    </div>
@endsection
