# Catatan Revisi Proposal / Laporan — ZYURA01 Store

Dokumen ini mencatat perbedaan antara kondisi awal proposal (sejauh yang tercatat pada
brief proyek) dengan implementasi final, beserta asumsi yang perlu dikonfirmasi ke dosen
pembimbing sebelum laporan dicetak.

## 1. Asumsi model bisnis barang: titip jual (konsinyasi)

Brief tidak mengisi rincian model kepemilikan barang secara eksplisit. Implementasi
memakai **titip jual (konsinyasi)**:

- Mitra UMKM menitipkan barang ke Bakul Ingser tanpa pembayaran di muka dari Bakul.
- Restock yang disetujui Mitra **langsung mendistribusikan stok** ke etalase Bakul; tidak
  ada tagihan pembayaran restock.
- Setoran ke Mitra baru muncul dari **barang yang laku** (harga dasar per unit yang
  terjual, dicatat saat pesanan selesai atau saat Bakul mencatat penjualan luar website).
- Retur titip jual disediakan: Bakul mengajukan, Mitra menyetujui/menolak; bila disetujui,
  stok kembali ke Mitra.

**Tindakan manual:** konfirmasi ke pembimbing apakah model ini sesuai proposal. Bila
proposal menulis model lain (misalnya Bakul membeli putus), sesuaikan laporan atau minta
penyesuaian kode.

## 2. Algoritma rekomendasi

Yang terpasang tetap **Content-Based Filtering (CBF)** dengan pembobotan **TF-IDF** dan
kemiripan **cosine** antarfitur teks produk. Penyesuaian pada implementasi final:
rekomendasi dan etalase hanya menampilkan produk yang **stoknya tersedia** (scope
`Product::scopeInEtalase` / filter stok), sehingga produk habis tidak direkomendasikan.

**Tindakan manual:** bila proposal menyebut algoritma lain (collaborative filtering, Apriori,
dsb.), revisi proposal agar sesuai dengan CBF, atau tambahkan justifikasi pemilihan CBF.

## 3. Biaya layanan platform

Implementasi memakai biaya layanan **linear Rp 500–Rp 5.000** yang proporsional terhadap
nilai transaksi dengan ambang `threshold` Rp 500.000 (dapat diatur lewat
`PLATFORM_FEE_MIN` / `PLATFORM_FEE_MAX` di `.env`, lihat `config/zyura.php`).

**Perlu dicek:** bila proposal menyebut **2%** dari nilai transaksi, maka angka itu
**berbeda** dari kode saat ini. Pilih salah satu: sesuaikan laporan ke skema linear
Rp 500–Rp 5.000, atau minta perubahan rumus di kode. Jangan menuliskan angka yang tidak
cocok dengan kode saat sidang.

## 4. Fitur yang ditambahkan/diperbaiki di luar daftar awal

- Penjualan luar website (`OfflineSale`, `/bakul/penjualan-luar`) untuk mencatat penjualan
  WhatsApp/tunai dan kewajiban setoran harga dasar.
- Retur titip jual (`StockReturn`, `/bakul/retur`, `/mitra/retur`).
- Halaman **Status WA** (`/bakul/etalase/{resellerProduct}/status-wa`) berisi foto, harga,
  dan teks siap salin.
- Ringkasan per Mitra di dasbor Bakul.
- Penyimpanan bukti (pembayaran, setoran, restock) di disk privat dan penyajian lewat rute
  berotorisasi `/bukti/{path}`.
- Halaman galat 403/404/500 berbahasa Indonesia, perbaikan chatbot (hanya produk basis
  data + fallback lokal, bersih dari Markdown), perbaikan rekomendasi berstok,
  perbaikan tampilan ponsel, `PUBLIC_URL` untuk tautan email, `trustProxies` hanya
  loopback, serta penyesuaian phpMyAdmin (login otomatis hanya lokal, wajib login di
  domain).
- Scheduler `zyura:expire-orders` setiap 10 menit (membatalkan `pending_payment` > 24 jam
  dan mengembalikan stok).

Jika fitur-fitur ini tidak ada di proposal, tambahkan sebagai "pengembangan implementasi"
atau sesuaikan ruang lingkup di laporan.

## 5. Perubahan nama berkas/folder

- Folder konfigurasi server yang semula bernama `deploy/` diganti menjadi
  **`konfigurasi-server/`** agar mudah dikenali saat dioperasikan manual:
  - `konfigurasi-server/apache/httpd.conf` (contoh Apache)
  - `konfigurasi-server/frankenphp/Caddyfile` dan `README.md` (contoh FrankenPHP)
- Skrip operasional baru di akar proyek: **`jalankan.bat`** dan **`matikan-aplikasi.bat`**.
- Dokumen di `docs/` memakai nama deskriptif berbahasa Indonesia:
  `panduan-pengujian-blackbox.md`, `panduan-perawatan-aplikasi.md`,
  `panduan-demo-sidang.md`, `catatan-revisi-proposal.md`,
  `panduan-akses-cloudflare.md`.
- Nama berkas lama yang tidak berkaitan dengan alur operasional sehari-hari belum dihapus
  dan perlu persetujuan pemilik proyek sebelum dibersihkan (daftar di laporan akhir dan
  `panduan-perawatan-aplikasi.md`).

## 6. Daftar pustaka acuan (nyata, dapat dilacak)

Pustaka berikut adalah rujukan nyata untuk teori rekomendasi CBF/TF-IDF-cosine dan teknologi
yang dipakai. **Studi terdahulu khusus ZYURA01/UMKM belum dimasukkan di sini**; mahasiswa
harus menambahkan dan memeriksa sendiri artikel/penelitian terdahulu yang dikutip di
proposal (jangan mengarang judul/penulis atau hasil penelitian).

1. Aggarwal, C. C. (2016). *Recommender Systems: The Textbook*. Springer.
2. Lops, P., de Gemmis, M., & Semeraro, G. (2011). Content-based recommender systems:
   State of the art and trends. Dalam F. Ricci, L. Rokach, & B. Shapira (Eds.),
   *Recommender Systems Handbook* (hlm. 73–105). Springer.
3. Manning, C. D., Raghavan, P., & Schütze, H. (2008). *Introduction to Information
   Retrieval*. Cambridge University Press. (Bab 6, 8: TF-IDF dan cosine similarity.)
4. Pazzani, M. J., & Billsus, D. (2007). Content-based recommendation systems. Dalam
   P. Brusilovsky, A. Kobsa, & W. Nejdl (Eds.), *The Adaptive Web* (LNCS 4321,
   hlm. 325–341). Springer.
5. Ramos, J. (2003). Using TF-IDF to determine word relevance in document queries.
   *Proceedings of the First Instructional Conference on Machine Learning*.
6. Ricci, F., Rokach, L., & Shapira, B. (Eds.). (2015). *Recommender Systems Handbook*
   (2nd ed.). Springer.
7. Salton, G., & McGill, M. J. (1983). *Introduction to Modern Information Retrieval*.
   McGraw-Hill.
8. Laravel. (2026). *Laravel 12.x Documentation*. Diakses dari <https://laravel.com/docs/12.x>
9. phpMyAdmin. (2026). *phpMyAdmin Documentation*. Diakses dari <https://docs.phpmyadmin.net/>
10. Cloudflare. (2026). *Cloudflare One / Tunnel Documentation*. Diakses dari
    <https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/>
    dan <https://developers.cloudflare.com/cloudflare-one/applications/>

Catatan penulisan: sesuaikan gaya sitasi dengan pedoman kampus. Verifikasi kembali detail
halaman/edisi sebelum dicetak; jangan menyalin klaim hasil penelitian dari sumber yang
belum dibaca.

## 7. Catatan pengujian dalam laporan

- Uji otomatis: `php artisan test` → **33 passed (217 assertions)** memakai SQLite
  `:memory:` (tidak mengubah basis data asli).
- Uji HTTP lokal/domain dan phpMyAdmin tercatat di `docs/panduan-pengujian-blackbox.md`.
- Batasan yang jujur: pemeriksaan visual browser/mobile, Cloudflare Access dashboard, dan
  login Google OAuth belum diverifikasi pada sesi terakhir dan harus dilakukan manual.
