# Panduan Pengujian Blackbox — ZYURA01 Store

Dokumen ini mencatat cara menguji aplikasi dari sisi pengguna (blackbox) beserta hasil
yang benar-benar sudah dijalankan pada proyek ini. Tanggal pengujian sesi terakhir:
**26 Desember 2026** (waktu lokal mesin pengembang).

> Catatan kejujuran: pengujian HTTP di bawah dilakukan dengan `curl` ke server lokal
> `http://127.0.0.1:8001` dan domain `https://zyura01store.web.id`. Pemeriksaan tampilan
> secara visual di browser (termasuk ukuran layar ponsel) **belum** dilakukan ulang pada
> sesi terakhir; itu masuk daftar periksa manual di bagian akhir.

---

## 1. Lingkungan pengujian

| Komponen | Nilai yang dipakai |
| --- | --- |
| Aplikasi | Laravel 12.70, PHP 8.2.12 (CLI), Blade + CSS/JS tanpa build step |
| Basis data | MariaDB portable proyek, port **3308**, database `zyura01_store` |
| Server lokal | `php artisan serve --host=127.0.0.1 --port=8001` |
| Domain publik | `https://zyura01store.web.id` lewat layanan Windows `cloudflared` |
| Data asli | 7 pengguna, 5 pesanan, 1 setoran, 2 Mitra (tidak diubah oleh pengujian) |
| Pengujian otomatis | `php artisan test` — SQLite `:memory:` (tidak menyentuh data asli) |

Akun demo yang dipakai untuk uji manual (lihat juga `README.md`):

| Peran | Login | Password |
| --- | --- | --- |
| Admin Web | `zyura01store@gmail.com` di `/admin/masuk` | `admin123` |
| Mitra UMKM | `mitra@zyura01.test` di `/masuk` | `password` |
| Bakul Ingser | `bakul@zyura01.test` di `/masuk` | `password` |
| Pembeli | `pembeli@zyura01.test` di `/masuk` | `password` |

Catatan: akun Bakul yang juga pernah menjadi Pembeli akan diarahkan ke `/pilih-peran`
setelah login. Pilih **Bakul** agar masuk ke panel `/bakul`.

---

## 2. Hasil pengujian otomatis

Perintah: `php artisan test`

Hasil sesi terakhir: **33 passed (217 assertions)**, tanpa kegagalan.

| Berkas uji | Cakupan |
| --- | --- |
| `tests/Feature/ApplicationTest.php` | Uji asap halaman publik, autentikasi, peran, keranjang, checkout, stok |
| `tests/Feature/PanelAuditTest.php` | Semua halaman panel per peran bisa dirender, pembatasan peran, redirect URI Google, pengalihan `/phpmyadmin` |
| `tests/Feature/PerbaikanTahap1Test.php` | Isolasi keranjang antar-Mitra, transisi pesanan, pembatalan mengembalikan stok sekali, kedaluwarsa pesanan, snapshot harga, utang setoran |
| `tests/Feature/PenyelesaianProyekTest.php` | Restock titip jual, setoran otomatis, penjualan luar website, retur, ringkasan Mitra di dasbor Bakul, status WA, perlindungan bukti bayar, chatbot, rekomendasi berstok, halaman galat Indonesia, tautan publik |

Waktu tempuh total suite pada mesin pengembang sekitar **221 detik**; `PanelAuditTest`
merender seluruh halaman panel sehingga makan waktu paling lama (±74 detik). Ini wajar
untuk PHP built-in server + MariaDB portabel di Windows.

---

## 3. Hasil pengujian HTTP lokal (server 8001)

### 3.1 Halaman publik tanpa login

| Halaman | Kode | Waktu muat (curl, setelah pemanasan) |
| --- | --- | --- |
| `/` (beranda) | 200 | ± 0,70 detik |
| `/produk` | 200 | ± 1–5 detik (muatan pertama lebih lambat) |
| `/kategori/snack-cemilan` | 200 | ± 0,69 detik |
| `/cara-kerja` | 200 | ± 0,57 detik |
| `/tentang` | 200 | ± 2,18 detik |
| `/masuk` | 200 | ± 2,00 detik |
| `/daftar`, `/gabung-bakul/daftar`, `/mitra/daftar` | 200 | ± 0,45–0,52 detik |
| `/keranjang` (tamu) | 200 | ± 0,53 detik |
| `/pilih-peran` (tanpa login) | 302 ke login | ± 0,42 detik |
| `/halaman-tidak-ada-xyz` | 404 (halaman galat Indonesia) | ± 0,36 detik |
| `/bukti/tidak-ada.pdf` | 404 | — |

### 3.2 Panel setelah login (cookie sesi)

Semua halaman berikut diuji dengan login sesuai peran dan mengembalikan **HTTP 200**:

- **Pembeli** (`/masuk` dengan `pembeli@zyura01.test`): `/akun`, `/akun/pesanan`,
  `/akun/profil`, `/akun/alamat`, `/akun/wishlist`, `/akun/notifikasi`, `/keranjang`.
  `/akun/profil` sempat melewati batas 25 detik pada percobaan berurutan, lalu berhasil
  **200 dalam 2,04 detik** saat diuji ulang; tidak ada galat di log Laravel.
- **Mitra** (`mitra@zyura01.test`): `/mitra`, `/mitra/produk`, `/mitra/kemitraan`,
  `/mitra/restock`, `/mitra/distribusi`, `/mitra/retur`, `/mitra/pesanan`, `/mitra/setoran`.
- **Bakul** (`bakul@zyura01.test`, memilih peran **Bakul** di `/pilih-peran`): `/bakul`,
  `/bakul/etalase`, `/bakul/etalase/6/status-wa`, `/bakul/retur`, `/bakul/penjualan-luar`,
  `/bakul/restock`, `/bakul/restock/baru`, `/bakul/pesanan`, `/bakul/setoran`,
  `/bakul/kemitraan`.
- **Admin Web** (`/admin/masuk` dengan `zyura01store@gmail.com`): `/admin`,
  `/admin/pengguna`, `/admin/mitra`, `/admin/bakul`, `/admin/produk`, `/admin/pesanan`,
  `/admin/konfirmasi-bayar`, `/admin/setoran`, `/admin/kategori`, `/admin/wilayah`,
  `/admin/pengaturan`, `/admin/basis-data`.

Waktu muat panel lokal bervariasi sekitar **0,5–12 detik** per halaman pada PHP built-in
server (halaman pertama tiap sesi cenderung lebih lama). Tidak ditemukan `local.ERROR`
baru di `storage/logs/laravel.log` selama pengujian HTTP sesi ini.

### 3.3 Pembatasan akses tanpa login

| Alamat | Hasil |
| --- | --- |
| `/admin` | 302 ke `/masuk` |
| `/mitra` | 302 ke `/masuk` |
| `/bakul` | 302 ke `/masuk` |
| `/akun` | 302 ke `/masuk` |

Login sebagai peran yang salah juga ditolak oleh middleware (diuji otomatis di
`PanelAuditTest`: "pembatasan peran menolak panel lain").

---

## 4. phpMyAdmin

| Uji | Hasil |
| --- | --- |
| `/phpmyadmin` (redirect) | 302 ke `/phpmyadmin/` |
| `/phpmyadmin/index.php` dari `127.0.0.1:8001` | **200**, judul "ZYURA01 Store (Lokal)", daftar basis data `zyura01_store` langsung tampil (login otomatis root lokal) |
| `/phpmyadmin/index.php` dengan header `Host: zyura01store.web.id` (simulasi domain di lokal) | **200**, halaman **form login** (`pma_username`), tidak ada data basis data yang tampil |
| `https://zyura01store.web.id/phpmyadmin/` (domain asli lewat tunnel) | **200**, halaman **form login** (`pma_username`) |
| Akun MariaDB `zyura_pma` | Terdaftar di 3 host (`127.0.0.1`, `localhost`, `::1`); uji koneksi `SELECT COUNT(*) FROM orders` berhasil (5 baris) |

Catatan keamanan: login tanpa kata sandi hanya aktif bila host permintaan adalah
`127.0.0.1`/`localhost`/`::1` **dan** koneksi berasal dari loopback. Mesin ini hanya
melayani server di `127.0.0.1:8001`; akses dari internet masuk lewat Cloudflare Tunnel
dengan host domain sehingga wajib login memakai `zyura_pma`. Kata sandi `zyura_pma`
disimpan di `.env` (`PHPMYADMIN_DB_PASSWORD`) dan sengaja tidak dituliskan di dokumen ini.

---

## 5. Domain publik lewat Cloudflare Tunnel

| Uji | Hasil |
| --- | --- |
| `https://zyura01store.web.id/` | **200**, judul "ZYURA01 Store — Makanan Lezat, Belanja Jadi Mudah!", ± 1,05 detik (ukuran respons ± 43,8 KB) |
| `https://zyura01store.web.id/phpmyadmin/` | **200**, form login phpMyAdmin, ± 8,9 detik pada permintaan pertama |
| Layanan `cloudflared` | Status Windows Service `RUNNING`, start otomatis (`AUTO_START`) |
| Konfigurasi asal | `cloudflared.exe tunnel run --token-file C:\ProgramData\cloudflared\token`; berkas token ada |

Yang **belum** bisa diverifikasi dari sisi pengembang karena butuh akses dashboard:

1. Kebijakan **Cloudflare Access** untuk melindungi `/phpmyadmin*` (dan opsional panel admin)
   dengan login email/OTP. Domain saat ini sudah bisa diakses publik; form login phpMyAdmin
   sudah wajib, tetapi lapisan Access tetap disarankan. Langkahnya ada di
   `docs/panduan-akses-cloudflare.md`.
2. Login Google OAuth: pendaftaran Redirect URI di Google Cloud Console harus dilakukan
   manual (lihat daftar di dokumen yang sama).

---

## 6. Perilaku bisnis yang diuji otomatis (rincian)

| Skenario | Hasil yang diharapkan | Status |
| --- | --- | --- |
| Restock titip jual | Mitra menyetujui restock → stok langsung terdistribusi ke Bakul, tanpa tagihan pembayaran restock | Lulus |
| Pesanan selesai | Setoran harga dasar otomatis dibuat di dalam transaksi; bila gagal, transisi dibatalkan | Lulus |
| Penjualan luar website | Bakul mencatat penjualan (WhatsApp/tunai) → stok berkurang, kewajiban harga dasar masuk setoran | Lulus |
| Retur titip jual | Pengajuan Bakul → persetujuan Mitra mengembalikan stok ke Mitra; penolakan tidak mengubah stok | Lulus |
| Ringkasan Mitra di dasbor Bakul | Menampilkan stok, barang laku, utang setoran, dan jatuh tempo per Mitra | Lulus |
| Status WA | Halaman menampilkan foto, harga, dan teks siap salin | Lulus |
| Bukti pembayaran | Hanya pemilik bukti, Bakul terkait, Mitra terkait, atau Admin yang boleh membuka `/bukti/{path}` | Lulus |
| Chatbot | Hanya menyebut produk dari basis data + fallback lokal, teks bersih dari Markdown | Lulus |
| Rekomendasi produk | Produk dengan stok habis tidak ditampilkan di etalase/rekomendasi | Lulus |
| Halaman galat 403/404/500 | Berbahasa Indonesia | Lulus (berkas tersedia; 404 diuji HTTP) |
| Tautan notifikasi & email | Tautan notifikasi relatif; tautan email memakai `PUBLIC_URL` | Lulus |

---

## 7. Daftar periksa manual yang masih perlu dilakukan pengguna

- [ ] Jalankan `jalankan.bat` (atau pastikan server 8001 & MariaDB hidup), lalu buka
      aplikasi di browser dan periksa tampilan desktop + ponsel.
- [ ] Di Cloudflare Zero Trust, buat Access Application untuk `zyura01store.web.id/phpmyadmin*`
      (dan opsional `/admin*`), lalu uji login email/OTP dari perangkat lain.
- [ ] Jika login Google ingin dipakai: daftarkan redirect URI di Google Cloud Console
      (`http://127.0.0.1:8001/auth/google/callback`,
      `http://localhost:8001/auth/google/callback`,
      `https://zyura01store.web.id/auth/google/callback`).
- [ ] Isi kredensial SMTP (`MAIL_*`) bila notifikasi email ingin benar-benar terkirim.
- [ ] Putuskan apakah data/berkas lama di daftar akhir laporan ingin dihapus.
- [ ] Tambahkan studi terdahulu dan sesuaikan proposal (lihat `docs/catatan-revisi-proposal.md`).
