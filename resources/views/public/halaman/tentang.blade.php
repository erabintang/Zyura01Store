@extends('layouts.app')

@section('title', 'Tentang ZYURA01 Store')

@section('content')
    <div class="wrap wrap--narrow page">
        <span class="badge badge--brand">Tentang kami</span>
        <h1 class="mt-2">ZYURA01 Store</h1>
        <p class="muted">
            Platform pemasaran dan pemesanan produk UMKM makanan di Kabupaten Brebes dengan model kemitraan reseller
            Bakul Ingser. Dibangun sebagai rancangan sistem empat peran: Admin Web, Mitra UMKM, Bakul Ingser, dan Pembeli.
        </p>

        <div class="card mt-3">
            <div class="card__body prose">
                <h2>Masalah yang kami rapikan</h2>
                <p>
                    Promosi produk UMKM sering tersebar di status WhatsApp, album ponsel, dan chat. Saat harga atau stok berubah,
                    informasi lama masih beredar, dan pencatatan setoran reseller dikerjakan manual.
                </p>
                <p>
                    ZYURA01 Store menyatukan katalog, kemitraan, distribusi stok, pesanan, konfirmasi pembayaran, setoran, dan biaya layanan
                    dalam satu alur yang bisa ditelusuri.
                </p>

                <h2>Empat peran, satu sistem</h2>
                <ul>
                    <li><strong>Admin Web</strong> — mengelola seluruh platform: akun, kategori & wilayah, monitoring transaksi, biaya layanan, dan laporan.</li>
                    <li><strong>Mitra UMKM</strong> — produk, opsi harga untuk Bakul, persetujuan kemitraan, distribusi stok, dan tagihan setoran.</li>
                    <li><strong>Bakul Ingser</strong> — etalase sendiri, memilih opsi harga Mitra, memproses pesanan, verifikasi bukti bayar, dan setoran.</li>
                    <li><strong>Pembeli</strong> — katalog transparan, keranjang, checkout, konfirmasi bayar, pelacakan status, dan ulasan.</li>
                </ul>

                <h2>Rekomendasi produk</h2>
                <p>
                    Produk yang mirip diurutkan memakai <em>content-based filtering</em>: teks nama, deskripsi, kategori, dan tag diubah menjadi
                    bobot TF-IDF, lalu kemiripannya dihitung dengan cosine similarity. Tidak ada klaim personalisasi berdasarkan riwayat pengguna.
                </p>
            </div>
        </div>

        <div class="card mt-2">
            <div class="card__body">
                <h3>Kontak</h3>
                <p class="small muted mb-0">
                    Brebes, Jawa Tengah ·
                    <a href="https://wa.me/6288237166905" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Customer service 0882-3716-6905</a> ·
                    halo@zyura01.store
                </p>
            </div>
        </div>
    </div>
@endsection
