@extends('layouts.app')

@section('title', 'Syarat & Ketentuan | SMEXPO')

@section('content')
    <div class="container">
        <nav class="crumbs" aria-label="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Syarat &amp; Ketentuan</span>
        </nav>

        <div class="page-head">
            <h1 class="page-title">Syarat &amp; Ketentuan</h1>
            <p class="page-desc">Terakhir diperbarui: {{ tanggal_id(now()) }}</p>
        </div>

        <div class="panel mt-2">
            <div class="panel-body prose" style="white-space:normal;">
                <h2 class="section-title mb-2" style="font-size:15px;">1. Ketentuan Umum</h2>
                <p>SMEXPO adalah marketplace yang mempertemukan pembeli dengan UMKM binaan Pertamina. Dengan menggunakan layanan ini, Anda menyetujui seluruh syarat dan ketentuan yang berlaku.</p>

                <h2 class="section-title mb-2 mt-4" style="font-size:15px;">2. Akun Pengguna</h2>
                <p>Pengguna wajib memberikan data yang benar dan menjaga kerahasiaan password. Aktivitas yang terjadi pada akun menjadi tanggung jawab pemilik akun. Akun dapat dihapus kapan saja melalui menu Akun Saya → Hapus Akun.</p>

                <h2 class="section-title mb-2 mt-4" style="font-size:15px;">3. Transaksi &amp; Pembayaran</h2>
                <p>Pembayaran dilakukan melalui Virtual Account BRIVA, BNI, Mandiri, dan PermataBank. Nomor Virtual Account dibuat otomatis per pesanan. Pesanan dipisah per toko karena setiap toko mengirim produknya sendiri.</p>

                <h2 class="section-title mb-2 mt-4" style="font-size:15px;">4. Pengiriman</h2>
                <p>Pembeli dapat memilih Gojek, GrabExpress, Deliveree, atau JNE. Tarif dan estimasi waktu pengiriman yang ditampilkan pada aplikasi ini merupakan simulasi untuk keperluan demonstrasi.</p>

                <h2 class="section-title mb-2 mt-4" style="font-size:15px;">5. Status Pesanan</h2>
                <p>Alur status pesanan adalah: Belum bayar → Menunggu konfirmasi → Sedang dikemas → Dikirim → Selesai. Pesanan dapat dibatalkan selama belum dikirim. Setelah status Dikirim, pembeli dapat menekan "Pesanan Diterima" untuk menyelesaikan pesanan.</p>

                <h2 class="section-title mb-2 mt-4" style="font-size:15px;">6. Ulasan &amp; Konten</h2>
                <p>Pembeli dapat memberikan ulasan setelah pesanan selesai. Ulasan harus relevan, tidak mengandung ujaran kebencian, dan tidak melanggar hukum yang berlaku.</p>

                <h2 class="section-title mb-2 mt-4" style="font-size:15px;">7. Penjual</h2>
                <p>Setiap pengguna dapat membuka toko gratis. Penjual bertanggung jawab atas kebenaran informasi produk, ketersediaan stok, dan kualitas barang yang dikirim.</p>

                <div class="alert alert-info mt-4 mb-0">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Aplikasi ini merupakan replikasi demo untuk keperluan pengembangan. Seluruh transaksi, nomor Virtual Account, dan pengiriman bersifat simulasi.
                </div>
            </div>
        </div>
    </div>
@endsection
