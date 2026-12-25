# Hasil Blackbox Testing — ZYURA01 Store

Tanggal audit: 25 Desember 2026
Server uji: `http://127.0.0.1:8001` (`php artisan serve`), database MySQL/MariaDB port 3308.
Metode: Chrome headless (CDP). PC 1440x900 tangkapan layar penuh; Android 390x844 (viewport).

## Ringkasan

- Total berkas PNG: **97**
- Tangkapan PC: **73 halaman** (termasuk 9 langkah tutorial Mitra dan halaman pembayaran thank-you)
- Tangkapan Android: **16 halaman**
- Semua URL yang diuji mengembalikan HTTP 200 (kecuali URL negatif `/halaman-tidak-ada` yang memang 404).
- Tidak ada error Blade ("Undefined variable"), Whoops, atau SQLSTATE pada semua halaman yang ditangkap.
- Login Google dilewati sesuai permintaan; login memakai email/password. Akun Bakul memilih peran di `/pilih-peran`.

## Perbaikan yang dilakukan

- `resources/views/public/thank-you.blade.php` — halaman `GET /pesanan/{order}/bayar` sebelumnya 500 karena variabel `$qrisImage`, `$qrisPayload`, `$fields` tidak terdefinisi. Sekarang view memetakan `$sellerQrisImage` / `$sellerQrisPayload` dari controller dan mendefinisikan `$fields = []`.

## Catatan / temuan yang belum diubah

1. Jawaban chat bot tampil sebagai teks mentah Markdown (mis. `**Bell**`) karena bubble bot memakai `textContent` (`public/assets/js/zyura.js`).
2. Chat bot menyebut produk yang tidak ada di katalog (contoh: keripik usus, makaron, basreng).
3. Halaman 404 dan 403 masih memakai template bawaan Laravel (bahasa Inggris).
4. Tombol chat mengambang (FAB) menutupi sebagian konten saat halaman digulir.
5. phpMyAdmin portabel dapat diakses publik di `/phpmyadmin/index.php`.
6. `.env` memakai `APP_DEBUG=true` (cocok untuk lokal, wajib `false` untuk produksi).
7. Item keranjang uji (cart_items id 5, dibuat 7 Des 2026) dipakai untuk menangkap halaman keranjang/checkout; dihapus setelah capture.

## Daftar tangkapan PC (1440x900)

| No | Berkas | Peran | URL | Judul halaman |
| --- | --- | --- | --- | --- |
| 1 | `pc-01-beranda.png` | Tamu (publik) | `/` | ZYURA01 Store — Makanan Lezat, Belanja Jadi Mudah! |
| 2 | `pc-02-katalog.png` | Tamu (publik) | `/produk` | Katalog Produk UMKM — ZYURA01 Store |
| 3 | `pc-03-detail-produk.png` | Tamu (publik) | `/produk/keripik-singkong` | Keripik Singkong Pedas Bu Tini 200g — ZYURA01 Store |
| 4 | `pc-04-kategori.png` | Tamu (publik) | `/kategori/bumbu-rempah` | Bumbu &amp; Rempah — Katalog ZYURA01 |
| 5 | `pc-05-keranjang-tamu.png` | Tamu (publik) | `/keranjang` | Keranjang — ZYURA01 Store |
| 6 | `pc-06-masuk.png` | Tamu (publik) | `/masuk` | Masuk — ZYURA01 Store |
| 7 | `pc-07-daftar.png` | Tamu (publik) | `/daftar` | Daftar Akun Pembeli — ZYURA01 Store |
| 8 | `pc-08-daftar-mitra.png` | Tamu (publik) | `/mitra/daftar` | Daftar Mitra UMKM — ZYURA01 Store |
| 9 | `pc-09-daftar-bakul.png` | Tamu (publik) | `/gabung-bakul/daftar` | Gabung Bakul Ingser — ZYURA01 Store |
| 10 | `pc-10-cara-kerja.png` | Tamu (publik) | `/cara-kerja` | Cara Kerja — ZYURA01 Store |
| 11 | `pc-11-tentang.png` | Tamu (publik) | `/tentang` | Tentang ZYURA01 Store |
| 12 | `pc-12-syarat.png` | Tamu (publik) | `/syarat-ketentuan` | Syarat &amp; Ketentuan — ZYURA01 Store |
| 13 | `pc-13-toko-mitra.png` | Tamu (publik) | `/umkm/dapur-bu-tini` | Dapur Bu Tini — Mitra UMKM ZYURA01 |
| 14 | `pc-14-toko-bakul.png` | Tamu (publik) | `/toko/toko-barokah` | Toko Barokah Brebes — Toko Bakul ZYURA01 |
| 15 | `pc-15-404.png` | Tamu (publik) | `/halaman-tidak-ada` | Not Found |
| 16 | `pc-16-masuk-admin.png` | Tamu (publik) | `/admin/masuk` | Masuk Admin Web — ZYURA01 Store |
| 17 | `pc-20-akun-dasbor.png` | Pembeli | `/akun` | Dasbor Pembeli — ZYURA01 Store |
| 18 | `pc-21-akun-profil.png` | Pembeli | `/akun/profil` | Profil Akun — ZYURA01 Store |
| 19 | `pc-22-akun-alamat.png` | Pembeli | `/akun/alamat` | Alamat Pengiriman — ZYURA01 Store |
| 20 | `pc-23-akun-wishlist.png` | Pembeli | `/akun/wishlist` | Wishlist — ZYURA01 Store |
| 21 | `pc-24-akun-pesanan.png` | Pembeli | `/akun/pesanan` | Pesanan Saya — ZYURA01 Store |
| 22 | `pc-25-akun-pesanan-detail.png` | Pembeli | `/akun/pesanan/ZYR-261206-3CH1Y` | Pesanan ZYR-261206-3CH1Y — ZYURA01 Store |
| 23 | `pc-26-akun-notifikasi.png` | Pembeli | `/akun/notifikasi` | Notifikasi — ZYURA01 Store |
| 24 | `pc-27-keranjang.png` | Pembeli | `/keranjang` | Keranjang — ZYURA01 Store |
| 25 | `pc-28-checkout.png` | Pembeli | `/checkout` | Checkout — ZYURA01 Store |
| 26 | `pc-28-pay-thankyou.png` | Pembeli | `/pesanan/ZYR-261206-3CH1Y/bayar` | Konfirmasi Pembayaran ZYR-261206-3CH1Y — ZYURA01 Store |
| 27 | `pc-29-chatbot.png` | Pembeli | `/` | ZYURA01 Store — Makanan Lezat, Belanja Jadi Mudah! |
| 28 | `pc-30-mitra-dasbor.png` | Mitra UMKM | `/mitra` | Dasbor Mitra — ZYURA01 Store |
| 29 | `pc-31-mitra-produk.png` | Mitra UMKM | `/mitra/produk` | Produk Mitra — ZYURA01 Store |
| 30 | `pc-32-mitra-produk-baru.png` | Mitra UMKM | `/mitra/produk/baru` | Produk Baru — ZYURA01 Store |
| 31 | `pc-33-mitra-produk-edit.png` | Mitra UMKM | `/mitra/produk/keripik-singkong/edit` | Edit Produk — ZYURA01 Store |
| 32 | `pc-34-mitra-kemitraan.png` | Mitra UMKM | `/mitra/kemitraan` | Kemitraan — ZYURA01 Store |
| 33 | `pc-35-mitra-kemitraan-detail.png` | Mitra UMKM | `/mitra/kemitraan/1` | Detail Kemitraan — ZYURA01 Store |
| 34 | `pc-36-mitra-restock.png` | Mitra UMKM | `/mitra/restock` | Permintaan Restock — ZYURA01 Store |
| 35 | `pc-37-mitra-distribusi.png` | Mitra UMKM | `/mitra/distribusi` | Distribusi Stok — ZYURA01 Store |
| 36 | `pc-38-mitra-distribusi-baru.png` | Mitra UMKM | `/mitra/distribusi/baru` | Catat Distribusi — ZYURA01 Store |
| 37 | `pc-39-mitra-pesanan.png` | Mitra UMKM | `/mitra/pesanan` | Pesanan Masuk — ZYURA01 Store |
| 38 | `pc-40-mitra-pesanan-detail.png` | Mitra UMKM | `/mitra/pesanan/ZYR-261127-UIVBS` | Pesanan ZYR-261127-UIVBS — ZYURA01 Store |
| 39 | `pc-41-mitra-setoran.png` | Mitra UMKM | `/mitra/setoran` | Setoran Bakul — ZYURA01 Store |
| 40 | `pc-42-mitra-setoran-detail.png` | Mitra UMKM | `/mitra/setoran/1` | Setoran STL-261206-0ZJIS — ZYURA01 Store |
| 41 | `pc-43-mitra-toko.png` | Mitra UMKM | `/mitra/toko` | Profil Toko Mitra — ZYURA01 Store |
| 42 | `pc-44-tutorial-langkah-1.png`<br>`pc-44-tutorial-langkah-2.png`<br>`pc-44-tutorial-langkah-3.png`<br>`pc-44-tutorial-langkah-4.png`<br>`pc-44-tutorial-langkah-5.png`<br>`pc-44-tutorial-langkah-6.png`<br>`pc-44-tutorial-langkah-7.png`<br>`pc-44-tutorial-langkah-8.png`<br>`pc-44-tutorial-langkah-9.png` | Mitra UMKM | `/mitra` | Dasbor Mitra — ZYURA01 Store |
| 43 | `pc-50-bakul-dasbor.png` | Bakul Ingser | `/bakul` | Dasbor Bakul — ZYURA01 Store |
| 44 | `pc-51-bakul-etalase.png` | Bakul Ingser | `/bakul/etalase` | Etalase Bakul — ZYURA01 Store |
| 45 | `pc-52-bakul-restock.png` | Bakul Ingser | `/bakul/restock` | Restock Stok — ZYURA01 Store |
| 46 | `pc-53-bakul-restock-baru.png` | Bakul Ingser | `/bakul/restock/baru` | Minta Restock — ZYURA01 Store |
| 47 | `pc-54-bakul-kemitraan.png` | Bakul Ingser | `/bakul/kemitraan` | Kemitraan Bakul — ZYURA01 Store |
| 48 | `pc-55-bakul-kemitraan-detail.png` | Bakul Ingser | `/bakul/kemitraan/1` | Detail Kemitraan — ZYURA01 Store |
| 49 | `pc-56-bakul-perjanjian.png` | Bakul Ingser | `/bakul/kemitraan/1/perjanjian` | Perjanjian Kemitraan — ZYURA01 Store |
| 50 | `pc-57-bakul-pesanan.png` | Bakul Ingser | `/bakul/pesanan` | Pesanan Toko — ZYURA01 Store |
| 51 | `pc-58-bakul-pesanan-detail.png` | Bakul Ingser | `/bakul/pesanan/ZYR-261127-UIVBS` | Pesanan ZYR-261127-UIVBS — ZYURA01 Store |
| 52 | `pc-60-bakul-konfirmasi.png` | Bakul Ingser | `/bakul/konfirmasi-bayar` | Konfirmasi Pembayaran — ZYURA01 Store |
| 53 | `pc-61-bakul-setoran.png` | Bakul Ingser | `/bakul/setoran` | Setoran ke Mitra — ZYURA01 Store |
| 54 | `pc-62-bakul-toko.png` | Bakul Ingser | `/bakul/toko` | Profil Toko Bakul — ZYURA01 Store |
| 55 | `pc-70-admin-dasbor.png` | Admin Web | `/admin` | Dasbor Admin Web — ZYURA01 Store |
| 56 | `pc-71-admin-pengguna.png` | Admin Web | `/admin/pengguna` | Kelola Pengguna — ZYURA01 Store |
| 57 | `pc-72-admin-pengguna-baru.png` | Admin Web | `/admin/pengguna/baru` | Akun Baru — ZYURA01 Store |
| 58 | `pc-73-admin-pengguna-edit.png` | Admin Web | `/admin/pengguna/6/edit` | Edit Akun — ZYURA01 Store |
| 59 | `pc-74-admin-mitra.png` | Admin Web | `/admin/mitra` | Mitra UMKM — ZYURA01 Store |
| 60 | `pc-75-admin-bakul.png` | Admin Web | `/admin/bakul` | Bakul Ingser — ZYURA01 Store |
| 61 | `pc-76-admin-restock.png` | Admin Web | `/admin/restock` | Restock — ZYURA01 Store |
| 62 | `pc-77-admin-kategori.png` | Admin Web | `/admin/kategori` | Kategori Produk — ZYURA01 Store |
| 63 | `pc-78-admin-wilayah.png` | Admin Web | `/admin/wilayah` | Wilayah Layanan — ZYURA01 Store |
| 64 | `pc-79-admin-produk.png` | Admin Web | `/admin/produk` | Semua Produk — ZYURA01 Store |
| 65 | `pc-80-admin-pesanan.png` | Admin Web | `/admin/pesanan` | Semua Pesanan — ZYURA01 Store |
| 66 | `pc-81-admin-pesanan-detail.png` | Admin Web | `/admin/pesanan/ZYR-261127-UIVBS` | Pesanan ZYR-261127-UIVBS — ZYURA01 Store |
| 67 | `pc-82-admin-konfirmasi.png` | Admin Web | `/admin/konfirmasi-bayar` | Dashboard Submission Pembayaran — ZYURA01 Store |
| 68 | `pc-83-admin-setoran.png` | Admin Web | `/admin/setoran` | Setoran &amp; Piutang — ZYURA01 Store |
| 69 | `pc-84-admin-biaya.png` | Admin Web | `/admin/biaya-layanan` | Biaya Layanan Platform — ZYURA01 Store |
| 70 | `pc-85-admin-pengaturan.png` | Admin Web | `/admin/pengaturan` | Pengaturan Pembayaran — ZYURA01 Store |
| 71 | `pc-86-admin-basisdata.png` | Admin Web | `/admin/basis-data` | Basis Data — ZYURA01 Store |
| 72 | `pc-87-admin-tabel-users.png` | Admin Web | `/admin/basis-data/tabel/users` | Tabel users — ZYURA01 Store |
| 73 | `pc-88-admin-laporan.png` | Admin Web | `/admin/laporan` | Laporan Ekspor — ZYURA01 Store |

## Daftar tangkapan Android (390x844)

| No | Berkas | Peran | URL | Judul halaman |
| --- | --- | --- | --- | --- |
| 1 | `android-01-beranda.png` | Tamu (publik) | `/` | ZYURA01 Store — Makanan Lezat, Belanja Jadi Mudah! |
| 2 | `android-02-katalog.png` | Tamu (publik) | `/produk` | Katalog Produk UMKM — ZYURA01 Store |
| 3 | `android-03-detail-produk.png` | Tamu (publik) | `/produk/keripik-singkong` | Keripik Singkong Pedas Bu Tini 200g — ZYURA01 Store |
| 4 | `android-04-masuk.png` | Tamu (publik) | `/masuk` | Masuk — ZYURA01 Store |
| 5 | `android-05-akun.png` | Pembeli | `/akun` | Dasbor Pembeli — ZYURA01 Store |
| 6 | `android-06-pesanan.png` | Pembeli | `/akun/pesanan` | Pesanan Saya — ZYURA01 Store |
| 7 | `android-07-keranjang.png` | Pembeli | `/keranjang` | Keranjang — ZYURA01 Store |
| 8 | `android-08-checkout.png` | Pembeli | `/checkout` | Checkout — ZYURA01 Store |
| 9 | `android-09-pay-thankyou.png` | Pembeli | `/pesanan/ZYR-261206-3CH1Y/bayar` | Konfirmasi Pembayaran ZYR-261206-3CH1Y — ZYURA01 Store |
| 10 | `android-10-chatbot.png` | Pembeli | `/` | ZYURA01 Store — Makanan Lezat, Belanja Jadi Mudah! |
| 11 | `android-11-mitra.png` | Mitra UMKM | `/mitra` | Dasbor Mitra — ZYURA01 Store |
| 12 | `android-12-mitra-produk.png` | Mitra UMKM | `/mitra/produk` | Produk Mitra — ZYURA01 Store |
| 13 | `android-13-bakul.png` | Bakul Ingser | `/bakul` | Dasbor Bakul — ZYURA01 Store |
| 14 | `android-14-bakul-etalase.png` | Bakul Ingser | `/bakul/etalase` | Etalase Bakul — ZYURA01 Store |
| 15 | `android-15-admin.png` | Admin Web | `/admin` | Dasbor Admin Web — ZYURA01 Store |
| 16 | `android-16-admin-tabel.png` | Admin Web | `/admin/basis-data/tabel/users` | Tabel users — ZYURA01 Store |

## Cara mengulang

1. Jalankan `php artisan serve --host=127.0.0.1 --port=8001`.
2. Login tiap peran (email/password) lalu simpan cookie jar.
3. Jalankan driver CDP dengan daftar pekerjaan `jobs-pc.json` dan `jobs-android.json`.
