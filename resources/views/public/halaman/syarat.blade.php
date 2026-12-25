@extends('layouts.app')

@section('title', 'Syarat & Ketentuan — ZYURA01 Store')

@section('content')
    <div class="wrap wrap--narrow page">
        <span class="badge badge--brand">Legal</span>
        <h1 class="mt-2">Syarat & ketentuan</h1>
        <p class="muted">Berlaku untuk seluruh pengguna platform ZYURA01 Store.</p>

        <div class="card mt-3">
            <div class="card__body prose">
                <h2>1. Akun dan peran</h2>
                <p>Setiap pengguna bertanggung jawab atas keamanan akunnya. Peran Admin Web, Mitra UMKM, Bakul Ingser, dan Pembeli memiliki hak akses yang berbeda dan tidak dapat dipertukarkan tanpa persetujuan admin.</p>

                <h2>2. Kemitraan reseller</h2>
                <p>Kemitraan aktif setelah dua persetujuan: Mitra menyetujui permohonan, lalu Bakul menyetujui versi perjanjian. Perubahan perjanjian memerlukan persetujuan baru.</p>

                <h2>3. Harga dan stok</h2>
                <p>Mitra menetapkan harga dasar dan opsi harga jual. Bakul wajib memilih salah satu opsi aktif dan tidak menjual di bawah ketentuan. Stok Mitra dan stok Bakul dicatat terpisah, dan jumlah tersedia tidak boleh negatif.</p>

                <h2>4. Pembayaran</h2>
                <p>Pembayaran dilakukan melalui transfer bank, QRIS, atau e-wallet Virtual Account yang tertera pada halaman konfirmasi. Bukti pembayaran diverifikasi manual oleh toko. Satu order hanya menerima satu konfirmasi aktif.</p>

                <h2>5. Pembatalan dan pengembalian</h2>
                <p>Pembeli dapat membatalkan pesanan selama status belum diproses. Permasalahan produk diselesaikan langsung dengan toko Bakul dan Mitra terkait.</p>

                <h2>6. Biaya layanan</h2>
                <p>Platform mengenakan biaya layanan Rp 500 hingga Rp 5.000 per transaksi, dihitung proporsional terhadap nilai transaksi dan disimpan sebagai snapshot pada pesanan.</p>

                <h2>7. Data pribadi</h2>
                <p>Data alamat dan kontak hanya digunakan untuk memproses pesanan dan ditampilkan kepada peran yang membutuhkan. Data keuangan internal Mitra tidak ditampilkan kepada Pembeli.</p>
            </div>
        </div>
    </div>
@endsection
