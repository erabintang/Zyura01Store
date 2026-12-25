@extends('layouts.app')

@section('title', 'Cara Kerja — ZYURA01 Store')

@section('content')
    <div class="wrap page">
        <div class="section-head">
            <div>
                <span class="badge badge--brand">Panduan</span>
                <h1 class="mt-2 mb-1">Cara kerja ZYURA01 Store</h1>
                <p class="mb-0 muted">Alur untuk pembeli, Bakul Ingser, dan Mitra UMKM.</p>
            </div>
        </div>

        <div class="grid grid-3">
            <div class="card">
                <div class="card__body">
                    <div class="stat__icon"><i class="fa-solid fa-basket-shopping"></i></div>
                    <h2 style="font-size:1.15rem;">Untuk pembeli</h2>
                    <ol class="small muted" style="padding-left:18px;">
                        <li>Jelajahi katalog, filter kategori/mitra/harga.</li>
                        <li>Buka produk, lihat toko Bakul penjual dan asal Mitra.</li>
                        <li>Tambahkan ke keranjang, isi alamat, pilih kurir.</li>
                        <li>Bayar lewat transfer bank, QRIS, atau VA e-wallet.</li>
                        <li>Kirim bukti di halaman thank-you, pantau status dan email.</li>
                    </ol>
                </div>
            </div>

            <div class="card">
                <div class="card__body">
                    <div class="stat__icon"><i class="fa-solid fa-handshake"></i></div>
                    <h2 style="font-size:1.15rem;">Untuk Bakul Ingser</h2>
                    <ol class="small muted" style="padding-left:18px;">
                        <li>Daftar akun, lengkapi profil toko.</li>
                        <li>Pilih Mitra UMKM lalu kirim permohonan kemitraan.</li>
                        <li>Setelah disetujui Mitra, baca dan setujui perjanjian.</li>
                        <li>Terima distribusi stok, pilih salah satu opsi harga Mitra.</li>
                        <li>Tampilkan produk di etalase, proses pesanan, verifikasi bukti bayar.</li>
                        <li>Setorkan kewajiban ke Mitra dengan bukti transfer.</li>
                    </ol>
                </div>
            </div>

            <div class="card">
                <div class="card__body">
                    <div class="stat__icon"><i class="fa-solid fa-store"></i></div>
                    <h2 style="font-size:1.15rem;">Untuk Mitra UMKM</h2>
                    <ol class="small muted" style="padding-left:18px;">
                        <li>Kelola profil usaha dan produk master.</li>
                        <li>Tetapkan opsi harga yang boleh dipilih Bakul.</li>
                        <li>Setujui permohonan kemitraan atau undang Bakul baru.</li>
                        <li>Catat distribusi stok ke Bakul.</li>
                        <li>Pantau pesanan dan verifikasi setoran.</li>
                    </ol>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card__body">
                <h2 style="font-size:1.2rem;">Aturan penting</h2>
                <div class="grid grid-2 small muted">
                    <div>
                        <p><strong>Kemitraan dua persetujuan.</strong> Aktif hanya setelah Mitra menyetujui permohonan dan Bakul menyetujui versi perjanjian.</p>
                        <p><strong>Harga dikendalikan Mitra.</strong> Bakul memilih dari opsi yang disediakan, bukan mengetik nominal bebas.</p>
                    </div>
                    <div>
                        <p><strong>Snapshot histori.</strong> Harga, alamat, dan item disimpan saat checkout agar riwayat tidak berubah.</p>
                        <p><strong>Data internal terlindungi.</strong> Harga dasar, margin, dan rincian setoran tidak ditampilkan ke pembeli.</p>
                    </div>
                </div>
                <a href="{{ route('catalog.index') }}" class="btn mt-1">Mulai belanja</a>
            </div>
        </div>
    </div>
@endsection
