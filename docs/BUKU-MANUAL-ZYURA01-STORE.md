# Buku Manual Lengkap — ZYURA01 Store

Buku manual ini menjelaskan **semua peran, semua alur bisnis, semua menu, langkah pemakaian,
kesulitan yang sering muncul beserta solusinya**. Isi buku ini disusun dari kode aplikasi yang
ada di repositori ini, bukan dari dugaan.

Daftar isi:

1. Tentang aplikasi dan teknologinya
2. Menjalankan, mematikan, dan akun demo
3. Peran pengguna dan aturan isolasi data
4. Alur bisnis utama dari awal sampai akhir
5. Panduan langkah demi langkah tiap peran
   - 5.1 Pengunjung umum (tanpa login)
   - 5.2 Pembeli
   - 5.3 Bakul Ingser
   - 5.4 Mitra UMKM
   - 5.5 Admin Web
6. Aturan perhitungan: ongkir, biaya layanan, setoran, margin
7. Chatbot, suara (TTS/STT), rekomendasi
8. Keamanan, bukti privat, dan phpMyAdmin
9. Kesulitan umum dan cara mengatasi
10. Pengujian aplikasi
11. Perawatan, backup, dan pemulihan
12. Daftar perintah penting
13. Daftar alamat halaman (peta URL)
14. Daftar dokumen lain

---

## 1. Tentang aplikasi dan teknologinya

ZYURA01 Store adalah platform pemasaran dan pemesanan produk UMKM makanan di Kabupaten Brebes
dengan rantai: **Mitra UMKM (pemasok) → Bakul Ingser (penjual) → Pembeli**.

- Bahasa & kerangka: PHP 8.2+, Laravel 12, Blade, CSS vanilla, JavaScript vanilla.
- Tanpa Vite dan tanpa Node.js; tidak ada langkah build.
- Basis data: MariaDB/MySQL portabel di dalam proyek (`storage/mysql`), port **3308**.
- Uji otomatis: PHPUnit/Laravel Test dengan SQLite `:memory:` (tidak menyentuh data asli).
- Dua alamat berjalan berdampingan dengan kode yang sama:
  - Lokal: <http://127.0.0.1:8001>
  - Publik (lewat Cloudflare Tunnel): <https://zyura01store.web.id>

---

## 2. Menjalankan, mematikan, dan akun demo

### 2.1 Menyalakan aplikasi (Windows, cara termudah)

Klik dua kali **`jalankan.bat`** di akar proyek. Skrip ini:

1. Memeriksa PHP dan menyalin `.env.example` ke `.env` bila `.env` belum ada.
2. Menjalankan `composer install` bila folder `vendor` belum ada.
3. Menjalankan `php artisan zyura:setup --no-interaction`: menyalakan MariaDB portabel, membuat
   database bila belum ada, menjalankan migrasi, dan menjalankan seeder **hanya bila tabel
   pengguna masih kosong**.
4. Memastikan MariaDB hidup di `127.0.0.1:3308`.
5. Menyalakan penjadwal (`php artisan schedule:work`) di jendela terpisah.
6. Menyalakan tunnel Cloudflare bila belum berjalan dan server aplikasi di jendela
   **"Server ZYURA01 Store"**.
7. Membuka browser ke <http://127.0.0.1:8001>.

Biarkan jendela **"Server ZYURA01 Store"** tetap terbuka selama aplikasi dipakai. Jendela
**"Penjadwal ZYURA01 Store"** boleh diminimalkan.

### 2.2 Menyalakan secara manual

```bash
composer install
php artisan zyura:setup --no-interaction
php artisan serve --host=127.0.0.1 --port=8001
# terminal lain, bila perlu penjadwal:
php artisan schedule:work
```

### 2.3 Mematikan aplikasi

Klik dua kali **`matikan-aplikasi.bat`**. Skrip menghentikan server, penjadwal, lalu menjalankan
`mysqladmin shutdown` pada MariaDB. Jangan mematikan `mysqld.exe` paksa dari Task Manager.

### 2.4 Akun demo

| Peran | Alamat masuk | Login | Password |
| --- | --- | --- | --- |
| Admin Web | `/admin/masuk` | `zyura01store@gmail.com` | `admin123` |
| Mitra UMKM | `/masuk` | `mitra@zyura01.test` | `password` |
| Bakul Ingser | `/masuk` | `bakul@zyura01.test` | `password` |
| Pembeli | `/masuk` | `pembeli@zyura01.test` | `password` |

Catatan:
- Akun Bakul dapat diminta memilih peran di `/pilih-peran` setelah login; pilih **Bakul Ingser**.
- Akun Bakul kedua untuk uji isolasi: `bakul2@zyura01.test` / `password`.
- Admin Web hanya bisa masuk lewat `/admin/masuk`, bukan dari `/masuk`.
- Sesi login disimpan per alamat. Login di `127.0.0.1:8001` tidak terbawa ke
  `zyura01store.web.id`, dan sebaliknya. Ini perilaku browser biasa, bukan kerusakan aplikasi.

### 2.5 Peringatan penting tentang data asli

**Jangan** menjalankan perintah yang menghapus data pada database asli:

- `php artisan migrate:fresh`
- `php artisan db:wipe`
- `DROP DATABASE` di phpMyAdmin
- `php artisan zyura:setup --fresh`
- `php artisan db:seed --force`

Perintah yang aman untuk database berisi data: `php artisan migrate --force`,
`php artisan optimize:clear`, `php artisan test` (memakai SQLite di memori).

---

## 3. Peran pengguna dan aturan isolasi data

| Peran (kode) | Tugas utama | Panel |
| --- | --- | --- |
| Admin Web (`super_admin`) | Mengawasi platform: akun, mitra, bakul, kategori, wilayah, produk, pesanan, konfirmasi pembayaran, setoran, biaya layanan, laporan, pengaturan, basis data | `/admin` |
| Mitra UMKM (`mitra`) | Pemilik produk: buat produk & opsi harga, setujui/undang kemitraan, kirim stok, setujui restock & retur, verifikasi setoran | `/mitra` |
| Bakul Ingser (`bakul`) | Penjual: ajukan kemitraan, minta restock, atur etalase, jual lewat website & luar website, ajukan retur, setor harga dasar, buat reels | `/bakul` |
| Pembeli (`pembeli`) | Pelanggan: belanja, checkout, kirim bukti bayar, ulasan, wishlist, ajukan jadi Bakul | `/akun` |

Aturan isolasi:
- Pembeli berhubungan dengan Bakul; Bakul berhubungan dengan Mitra; Mitra berhubungan dengan
  Admin Web.
- Harga publik adalah harga jual etalase Bakul. Harga dasar (modal) Mitra tidak pernah tampil
  ke Pembeli.
- Setiap rute panel dilindungi middleware peran. Controller juga memeriksa kepemilikan data
  (contoh: Mitra tidak bisa mengubah produk Mitra lain; Bakul tidak bisa membuka setoran Bakul
  lain; bukti bayar hanya dibuka pihak berhak).
- Pembeli yang kemitraannya disetujui Mitra berubah menjadi Bakul (boleh tetap berbelanja).
  Bila semua kemitraannya berakhir, akun kembali menjadi Pembeli.

Akun dengan status `suspended` (ditangguhkan) tidak bisa login. Akun baru mengikuti alur
verifikasi akun sesuai perannya; Mitra baru menunggu verifikasi Admin.

---

## 4. Alur bisnis utama dari awal sampai akhir

```
Mitra UMKM ──(titip jual / distribusi stok)──► Bakul Ingser ──(jual di website / luar website)──► Pembeli
     ▲                                              │                                                │
     │                                              │                                                ▼
     └────── setoran harga dasar (barang laku) ◄────┘                                  konfirmasi pembayaran
```

Urutan besar:

1. **Pendaftaran**: Pembeli lewat `/daftar`, Bakul lewat `/gabung-bakul/daftar`, Mitra lewat
   `/mitra/daftar`.
2. **Kemitraan**: Bakul mengajukan ke Mitra (atau Mitra mengundang Bakul). Mitra menyetujui.
   Bakul membaca dan menandatangani perjanjian digital. Kemitraan menjadi **aktif**.
3. **Produk**: Mitra membuat produk, mengunggah gambar, lalu membuat opsi harga untuk Bakul.
4. **Stok titip jual (konsinyasi)**: Bakul mengajukan restock → Mitra menyetujui → stok langsung
   masuk etalase Bakul tanpa pembayaran di muka. Mitra juga bisa mengirim stok langsung lewat
   Distribusi.
5. **Etalase**: Bakul menampilkan produk, memilih opsi harga, dan bisa membuat reels promosi.
6. **Belanja**: Pembeli menambah produk ke keranjang (satu pesanan hanya untuk satu toko Bakul
   dan satu Mitra), lalu checkout. Pesanan dibuat dengan status **Menunggu Pembayaran** dan stok
   Bakul terpotong.
7. **Pembayaran**: Pembeli mentransfer ke rekening/QRIS/e-wallet Bakul, lalu mengirim bukti.
   Bakul (atau Admin) memverifikasi. Pesanan menjadi **Diproses**.
8. **Pengiriman**: Bakul memproses, mengirim dengan nomor resi, lalu pesanan **Dikirim**.
9. **Selesai**: Pembeli (atau Bakul/Mitra/Admin) menandai pesanan **Selesai**. Sistem otomatis
   membuat tagihan **setoran** sebesar harga dasar barang yang terjual.
10. **Setoran**: Bakul membayar harga dasar ke Mitra dan mengunggah bukti. Mitra memverifikasi.
11. **Penjualan luar website**: penjualan lewat WhatsApp/tunai juga dicatat Bakul; stok berkurang
    dan kewajiban setoran bertambah.
12. **Retur**: barang titip jual yang tidak layak/tidak laku dikembalikan lewat pengajuan retur
    ke Mitra; stok kembali ke Mitra bila disetujui.

### Transisi status pesanan

| Status | Arti | Boleh pindah ke |
| --- | --- | --- |
| `pending_payment` | Menunggu Pembayaran | `waiting_confirmation`, `cancelled` |
| `waiting_confirmation` | Bukti Terkirim | `processing`, `pending_payment`, `cancelled` |
| `processing` | Diproses | `shipped`, `completed`, `cancelled` |
| `shipped` | Dikirim | `completed` |
| `completed` | Selesai | (akhir) |
| `cancelled` | Dibatalkan | (akhir) |

Aturan tambahan yang dijaga sistem:
- Status `processing`, `shipped`, dan `completed` hanya bisa dicapai setelah ada bukti
  pembayaran yang **diverifikasi**.
- Pembeli hanya bisa membatalkan saat status `pending_payment` atau `waiting_confirmation`.
- Pembatalan mengembalikan stok etalase Bakul tepat satu kali dan tercatat di mutasi stok.
- Pesanan `pending_payment` yang lewat 24 jam dibatalkan otomatis oleh penjadwal
  (`zyura:expire-orders`, berjalan setiap 10 menit) dan stoknya dikembalikan.
- Setiap perubahan status tercatat di riwayat status pesanan (pelaku, catatan, waktu).

---

## 5. Panduan langkah demi langkah tiap peran

### 5.1 Pengunjung umum (tanpa login)

1. **Beranda** (`/`): banner, pencarian produk, kategori pilihan, produk unggulan, produk terbaru,
   seksi reels promosi, dan tautan ke katalog.
2. **Katalog** (`/produk`): daftar produk etalase dengan filter kategori, status stok, dan
   pencarian. Klik kategori lewat `/kategori/{slug}`.
3. **Detail produk** (`/produk/{slug}`): foto, harga, stok, deskripsi, nama toko Bakul, tombol
   tambah ke keranjang, wishlist, produk rekomendasi (hanya yang berstok), dan ulasan pembeli.
4. **Halaman toko**: `/toko/{slug}` untuk toko Bakul dan `/umkm/{slug}` untuk profil Mitra.
   Bila sudah login sebagai Pembeli, Anda bisa mengajukan diri jadi Bakul di halaman Mitra.
5. **Halaman informasi**: `/cara-kerja`, `/gabung-bakul`, `/tentang`, `/syarat-ketentuan`.
6. **Reels** (`/reels`): gulir video vertikal promosi Bakul. Video disenyapkan saat mulai; tekan
   tombol suara untuk mendengarkan. Di tiap video ada deskripsi, kartu produk, dan tautan toko.
   Pakai tombol panah atas/bawah atau `Tab` untuk berpindah video.
7. **Chatbot**: tombol robot oranye di kanan bawah tampil di semua halaman publik, **tanpa perlu
   login**. Tulis pertanyaan, lalu tekan kirim atau Enter. Centang **Dengarkan jawaban (TTS)**
   bila ingin jawaban dibacakan. Tombol mikrofon (bila browser mendukung) untuk bertanya dengan
   suara. Lihat bagian 7 untuk detail.
8. **Keranjang dan checkout** tetap memerlukan login sebagai Pembeli.

### 5.2 Pembeli

**A. Mendaftar dan masuk**
1. Buka `/daftar`, isi nama, email, dan password, lalu kirim.
2. Masuk lewat `/masuk` dengan email/username dan password. Anda juga bisa memakai tombol
   **Masuk dengan Google** bila dikonfigurasi.
3. Bila akun masih menunggu verifikasi, Anda diarahkan ke `/menunggu-verifikasi`.

**B. Melengkapi profil dan alamat**
1. Buka `/akun/profil`: ubah nama, nomor HP, dan data lain. Ubah password lewat bagian password.
2. Buka `/akun/alamat`: tambah alamat pengiriman (label, penerima, nomor HP, jalan, kelurahan,
   kecamatan/kota, provinsi, kode pos). Tetapkan satu alamat sebagai **utama**.
3. Alamat dan nomor HP wajib lengkap sebelum checkout.

**C. Belanja**
1. Cari produk di `/produk` atau dari beranda. Buka detail produk.
2. Pilih jumlah lalu **Tambah ke keranjang**. Bila perlu, simpan ke **Wishlist** (`/akun/wishlist`).
3. Buka `/keranjang`: ubah jumlah atau hapus item.
4. Aturan keranjang: **satu pesanan hanya boleh berisi produk dari satu toko Bakul dan satu
   Mitra**. Bila tercampur, selesaikan terpisah per toko.
5. Buka `/checkout`: pilih alamat, pilih kurir, isi catatan. Total = subtotal produk + ongkos
   kirim + biaya layanan. Bila harga produk berubah sejak masuk keranjang, Anda harus menyetujui
   harga baru sebelum pesanan dibuat.
6. Kirim pesanan. Anda diarahkan ke halaman pembayaran (`/pesanan/{order}/bayar`) dengan nomor
   pesanan format `ZYR-YYMMDD-XXXXXX` dan batas bayar 24 jam.

**D. Membayar dan mengirim bukti**
1. Di halaman pembayaran, pilih metode: **Transfer Bank**, **QRIS**, atau **E-Wallet (VA)**.
2. Ikuti petunjuk yang tampil: rekening/QRIS/nomor VA tujuan dan nominal.
   - Pesanan biasa (dikirim): pembayaran **produk + ongkir** ke Bakul, dan **biaya layanan** ke
     platform. Siapkan **dua bukti**: bukti produk dan bukti fee layanan.
   - Pesanan **Ambil & Bayar di Tempat (pickup)**: produk dibayar tunai saat ambil; Anda hanya
     mengunggah satu bukti, yaitu bukti biaya layanan.
3. Isi form konfirmasi (nama pengirim, bank/e-wallet pengirim, nominal, catatan) dan unggah
   bukti (JPG/PNG/PDF, maks 4 MB). Kirim.
4. Status berubah menjadi **Bukti Terkirim** (`waiting_confirmation`). Pantau di
   `/akun/pesanan` atau `/pesanan/{order}/status`.
5. Bila bukti ditolak (alasan tampil di halaman pesanan), status kembali ke **Menunggu
   Pembayaran** dan Anda bisa mengunggah bukti baru.

**E. Pesanan diproses, dikirim, selesai**
1. Setelah Bakul/Admin memverifikasi bukti, status menjadi **Diproses**.
2. Setelah dikirim, status menjadi **Dikirim** dan nomor resi tampil di detail pesanan.
3. Setelah barang diterima, tekan tombol **Pesanan Selesai** di `/akun/pesanan/{order}`. Status
   menjadi **Selesai**.
4. Anda bisa membatalkan pesanan lewat tombol **Batalkan Pesanan** selama status masih Menunggu
   Pembayaran atau Bukti Terkirim. Stok otomatis kembali ke Bakul.
5. Setelah **Selesai**, Anda bisa memberi **ulasan** (rating dan komentar) dari halaman pesanan.
6. Notifikasi masuk tampil di lonceng header dan di `/akun/notifikasi`. Tandai dibaca satu per satu
   atau semua sekaligus.

### 5.3 Bakul Ingser

**A. Mendaftar**
1. Buka `/gabung-bakul/daftar`. Isi data akun dan bila perlu langsung pilih Mitra tujuan.
   Pendaftaran ini membuat akun berperan Bakul lengkap dengan profil toko.
2. Alternatif: daftar sebagai Pembeli (`/daftar`), lalu ajukan kemitraan ke Mitra lewat
   `/bakul/kemitraan/daftar` atau tombol di `/umkm/{slug}`. Saat Mitra menyetujui, akun Anda
   otomatis menjadi Bakul.

**B. Kemitraan**
1. Buka `/bakul/kemitraan/daftar`: pilih Mitra UMKM, isi catatan, kirim pengajuan.
2. Status awal `pending` (Menunggu Mitra). Anda bisa membatalkan/menunggu sampai Mitra
   memproses.
3. Setelah Mitra menyetujui, status menjadi `approved` (Menunggu Persetujuan Bakul). Buka
   `/bakul/kemitraan/{id}/perjanjian`, baca isi perjanjian, lalu tekan **Tanda Tangan**.
4. Kemitraan menjadi **Aktif** (`active`). Satu Bakul boleh bermitra dengan beberapa Mitra.
5. Bila Mitra menolak, status `rejected` dengan alasan. Bila Mitra mengeluarkan Anda, status
   `terminated`; bila tidak ada kemitraan lain, akun kembali menjadi Pembeli.

**C. Mengelola toko**
1. Buka `/bakul/toko`: atur nama toko, deskripsi, nomor kontak, alamat/kota, gambar QRIS toko,
   dan rekening bank (tambah/hapus rekening). Rekening dan QRIS toko dipakai Pembeli saat
   membayar.
2. Foto/logo diunggah sesuai batas ukuran di `.env`/`config/zyura.php`.

**D. Meminta stok (restock titip jual)**
1. Buka `/bakul/restock/baru`.
2. Pilih kemitraan aktif, produk, opsi harga, jumlah, dan catatan. Kirim.
3. Satu produk hanya boleh punya satu permintaan berstatus `pending`/`approved` pada kemitraan
   yang sama. Anda boleh membatalkan permintaan yang masih `pending`.
4. Saat Mitra menyetujui, stok langsung masuk etalase Anda **tanpa membayar di muka**. Stok
   gudang Mitra berkurang dan mutasi stok tercatat.
5. Bila Mitra menolak, alasan tampil di `/bakul/restock`. Ajukan lagi bila perlu.

**E. Mengatur etalase**
1. Buka `/bakul/etalase`: daftar produk yang sudah dikirim Mitra ke toko Anda.
2. Tombol **Tampil/Sembunyi** mengatur apakah produk tampil di katalog publik. Produk berstok 0
   tidak bisa ditampilkan; ajukan restock dulu.
3. Tombol ubah harga memilih **opsi harga** yang dibuat Mitra untuk produk itu. Harga jual yang
   dipilih dipakai sebagai harga publik.
4. Tombol **Status WA** (`/bakul/etalase/{id}/status-wa`) membuka foto produk, harga, dan teks
   promosi siap salin/berbagi ke WhatsApp.

**F. Reels promosi**
1. Buka `/bakul/reels`, lalu tombol **Buat Reels** (`/bakul/reels/baru`).
2. Pilih/unggah video (MP4 atau WebM, maksimal 80 MB, diunggah berpotongan per 512 KB).
3. Tulis **deskripsi** (wajib) dan pilih **1–6 produk milik Anda sendiri** dari etalase kemitraan
   aktif. Produk Bakul lain tidak bisa dipilih.
4. Simpan. Reels aktif langsung tampil di `/reels` dan beranda. Anda bisa menyembunyikan
   (`Tampil/Sembunyi`) atau menghapus reels lewat `/bakul/reels`.
5. Hanya akun Bakul yang boleh mengunggah video; endpoint unggah video menolak peran lain.

**G. Pesanan dan pembayaran**
1. Buka `/bakul/pesanan`: daftar pesanan yang masuk ke toko Anda. Klik untuk detail
   (`/bakul/pesanan/{order}`).
2. Buka `/bakul/konfirmasi-bayar`: daftar bukti pembayaran Pembeli. Klik untuk melihat bukti
   (dari disk privat). Tekan **Verifikasi** untuk menyetujui (pesanan otomatis **Diproses**),
   atau **Tolak** dengan alasan (pesanan kembali ke Menunggu Pembayaran dan Pembeli bisa
   mengirim ulang bukti).
3. Di halaman detail pesanan, majukan status sesuai alur: **Diproses → Dikirim** (isi nomor resi
   bila ada) **→ Selesai**. Perpindahan status divalidasi sistem; tidak bisa melompat sebelum
   pembayaran terverifikasi.
4. Bila pesanan dibatalkan, stok produk otomatis kembali ke etalase Anda.

**H. Penjualan luar website**
1. Buka `/bakul/penjualan-luar`.
2. Pilih produk etalase, jumlah, harga jual (tidak boleh di bawah harga dasar Mitra), kanal
   (`whatsapp`, `tunai`, `lainnya`), nama pembeli, catatan, dan tanggal penjualan.
3. Simpan. Stok etalase berkurang satu kali, dan harga dasar barang tersebut langsung menjadi
   kewajiban setoran ke Mitra.

**I. Retur titip jual**
1. Buka `/bakul/retur`: ajukan retur dengan memilih produk, jumlah, dan alasan.
2. Mitra menyetujui atau menolak di `/mitra/retur`. Bila disetujui, stok kembali ke gudang Mitra
   dan mutasi stok tercatat.

**J. Setoran ke Mitra**
1. Tagihan setoran muncul di `/bakul/setoran` setelah pesanan **Selesai** atau setelah ada
   penjualan luar. Tagihan berisi nomor setoran, total penjualan, komisi, harga dasar yang harus
   disetor, yang sudah dibayar, sisa, dan jatuh tempo (7 hari sejak dibuat).
2. Buka detail setoran, isi nominal, metode, catatan, dan unggah bukti pembayaran.
3. Mitra memverifikasi di `/mitra/setoran`. Setelah diverifikasi, status setoran menjadi
   `partial` (dibayar sebagian) atau `paid` (lunas).
4. Dasbor Bakul (`/bakul`) menampilkan ringkasan per Mitra: stok, barang laku, utang setoran,
   dan jatuh tempo.

### 5.4 Mitra UMKM

**A. Mendaftar dan verifikasi**
1. Buka `/mitra/daftar`: isi data akun dan profil usaha (nama usaha, pemilik, alamat, kontak).
2. Akun Mitra baru menunggu verifikasi Admin Web. Selama belum diverifikasi, panel Mitra belum
   terbuka penuh. Admin memverifikasi di `/admin/mitra`.

**B. Profil usaha**
1. Buka `/mitra/toko`: atur nama usaha, deskripsi, alamat, kontak, QRIS, dan rekening bank.

**C. Produk**
1. Buka `/mitra/produk` lalu **Tambah Produk** (`/mitra/produk/baru`).
2. Isi: nama, kategori, deskripsi singkat, deskripsi lengkap (editor, disanitasi otomatis agar
   aman), harga dasar (modal), stok gudang Mitra, berat (gram), minimal pesan, tag, dan centang
   **Aktif** / **Unggulan**.
3. Unggah foto produk: maksimal 8 gambar, tiap gambar maksimal 5 MB (JPG/PNG/WebP). Gambar
   diunggah berpotongan per 512 KB agar ringan; tombol unggah menampilkan progres. Bila
   JavaScript mati, unggah biasa tetap tersedia.
4. Simpan. Anda diarahkan ke halaman edit untuk menambah **opsi harga**.
5. Opsi harga: isi label (contoh "Kemasan 200g"), harga jual (minimal sama dengan harga dasar),
   dan masa berlaku (opsional). Margin dihitung otomatis. Opsi harga bisa diubah atau
   dinonaktifkan; bila sudah dipakai etalase Bakul, opsi tidak dihapus melainkan dinonaktifkan.
6. Tombol **Aktif/Nonaktif** menyembunyikan produk tanpa menghapus. Produk yang sudah pernah
   dipesan tidak bisa dihapus; nonaktifkan saja agar riwayat pesanan tetap utuh. Gambar bisa
   dihapus satu per satu.
7. Mutasi stok awal produk tercatat otomatis (`in_mitra`).

**D. Kemitraan**
1. Buka `/mitra/kemitraan`: daftar pengajuan Bakul.
2. **Setujui** pengajuan (bila pemohon masih Pembeli, akunnya otomatis menjadi Bakul dan dibuatkan
   profil toko; email bisa dikoreksi lebih dulu). Kemitraan masih menunggu Bakul menandatangani
   perjanjian sebelum aktif. **Tolak** dengan alasan.
3. Tombol **Undang Bakul** membuat akun Bakul baru beserta toko dan perjanjian; password awal
   dikirim ke email Bakul. Kemitraan menunggu tanda tangan Bakul.
4. Tombol **Keluarkan** mengakhiri kemitraan (`terminated`). Bila Bakul tidak punya kemitraan
   lain, akunnya kembali menjadi Pembeli dan tokonya dinonaktifkan.

**E. Mengirim stok dan restock titip jual**
1. `/mitra/restock`: daftar permintaan restock dari Bakul. Tekan **Setujui** → stok gudang
   Mitra berkurang dan stok etalase Bakul bertambah langsung (tanpa pembayaran di muka dari
   Bakul). Tekan **Tolak** dengan alasan bila stok tidak tersedia.
2. `/mitra/distribusi/baru`: kirim stok langsung ke Bakul dengan kemitraan aktif. Pilih Bakul,
   produk, opsi harga, jumlah, dan catatan. Halaman `/mitra/distribusi` menampilkan riwayat
   distribusi.
3. Data lama yang masih memakai pembayaran restock tetap bisa diverifikasi/ditolak lewat
   `/mitra/restock`.

**F. Retur**
1. Buka `/mitra/retur`: lihat pengajuan retur dari Bakul. **Setujui** → stok kembali ke gudang
   Mitra. **Tolak** dengan alasan bila tidak memenuhi ketentuan.

**G. Setoran**
1. Buka `/mitra/setoran`: daftar tagihan setoran Bakul. Buka detail untuk melihat rincian per
   barang dan bukti pembayaran.
2. Tekan **Verifikasi** pada bukti setoran → nominal yang sudah dibayar bertambah; status
   setoran menjadi `partial` atau `paid`. Tagihan dan setoran dibuat otomatis oleh sistem saat
   pesanan selesai atau penjualan luar dicatat, bukan dibuat manual.

**H. Pesanan**
1. Buka `/mitra/pesanan`: lihat pesanan yang memakai produk Anda. Di halaman detail, Mitra dapat
   memajukan status pesanan sesuai aturan transisi yang sama (setelah pembayaran terverifikasi).

### 5.5 Admin Web

Masuk hanya lewat `/admin/masuk`.

1. **Dasbor** (`/admin`): ringkasan pengguna, Mitra, Bakul, produk, pesanan, dan grafik.
2. **Pengguna** (`/admin/pengguna`): cari/filter akun, tambah pengguna baru
   (`/admin/pengguna/baru`), edit (`/admin/pengguna/{id}/edit`), ubah status
   (aktif/tangguhkan), dan hapus. Berguna untuk reset password atau memperbaiki email.
3. **Mitra UMKM** (`/admin/mitra`): verifikasi Mitra (ubah status), tambah Mitra baru.
4. **Bakul Ingser** (`/admin/bakul`): ubah status Bakul, hubungkan akun Bakul dengan profil
   toko (`/admin/bakul/hubungkan`).
5. **Kategori** (`/admin/kategori`): tambah, ubah, hapus kategori.
6. **Wilayah** (`/admin/wilayah`): tambah dan hapus wilayah/kecamatan pengiriman.
7. **Produk** (`/admin/produk`): pantau semua produk Mitra, aktifkan/nonaktifkan.
8. **Pesanan** (`/admin/pesanan`): lihat semua pesanan beserta detail dan riwayat status.
9. **Konfirmasi Bayar** (`/admin/konfirmasi-bayar`): lihat bukti pembayaran, **Verifikasi**
   (pesanan masuk Diproses) atau **Tolak** dengan alasan. Bukti dibuka lewat rute berizin
   `/bukti/{path}` dan tidak bisa diakses langsung dari `/storage`.
10. **Setoran** (`/admin/setoran`): pantau tagihan setoran Bakul ke Mitra.
11. **Restock** (`/admin/restock`): pantau permintaan restock titip jual.
12. **Biaya Layanan** (`/admin/biaya-layanan`): lihat aturan dan riwayat transaksi biaya layanan.
13. **Laporan** (`/admin/laporan`): laporan penjualan/pesanan; bisa diekspor (CSV) dan dicetak.
14. **Pengaturan** (`/admin/pengaturan`): nomor HP e-wallet, instruksi pembayaran, payload QRIS
    (harus diawali `000201`), unggah gambar QRIS, dan form konfirmasi pembayaran (pilih field yang
    aktif, label, tipe, wajib/tidak).
15. **Basis Data** (`/admin/basis-data`): panel baca-saja untuk melihat tabel dan mengekspor data;
    tidak ada kotak SQL bebas. Untuk pengelolaan penuh pakai phpMyAdmin (bagian 8).

---

## 6. Aturan perhitungan

### 6.1 Ongkos kirim (`ShippingService`)

| Kurir | Estimasi | Tarif dasar |
| --- | --- | --- |
| JNE Reguler | 2–4 hari | Rp 12.000 |
| J&T Express | 1–3 hari | Rp 10.000 |
| SiCepat | 1–2 hari | Rp 11.000 |
| POS Indonesia | 3–5 hari | Rp 9.000 |
| Ambil & Bayar di Tempat | Hari ini | Rp 0 |

- Pengali wilayah: kota sama = 1×, provinsi sama (beda kota) = 1,5×, luar provinsi = 2×.
- Sabtu dan Minggu: **gratis ongkir** untuk semua kurir.
- Tarif dibulatkan ke atas kelipatan Rp 500.

### 6.2 Biaya layanan platform
- Linear Rp 500 sampai Rp 5.000, dihitung dari nilai barang + ongkir.
- Rumus: `biaya = 500 + (5000 - 500) × min(nilai / 500.000, 1)`, lalu dibulatkan ke rupiah.
- Nilai transaksi Rp 500.000 atau lebih dikenai biaya maksimum Rp 5.000.
- Batas bisa diubah lewat `PLATFORM_FEE_MIN` dan `PLATFORM_FEE_MAX` di `.env`.
- Transaksi biaya tercatat di tabel transaksi biaya layanan dan bisa dipantau Admin.

### 6.3 Setoran (titip jual)
- Yang disetor Bakul ke Mitra adalah **harga dasar** barang yang terjual (bukan harga jual).
- Setoran dibuat/ditambah otomatis saat pesanan **Selesai** atau saat **penjualan luar** dicatat.
- Jatuh tempo 7 hari sejak tagihan dibuat. Status: `open`, `partial`, `paid` (dan `overdue`
  untuk yang lewat jatuh tempo).
- Komisi Bakul = harga jual − harga dasar. Biaya layanan platform dicatat terpisah.

### 6.4 Harga dan margin
- Harga jual tiap opsi harga wajib ≥ harga dasar produk.
- Margin opsi harga = `(harga jual − harga dasar) / harga dasar × 100%` (dibulatkan).
- Bakul memilih salah satu opsi harga untuk etalase. Pembeli selalu melihat harga jual etalase.

---

## 7. Chatbot, suara (TTS/STT), rekomendasi

### 7.1 Chatbot
- Tombol robot oranye ada di kanan bawah semua halaman publik (beranda, katalog, detail produk,
  toko, reels tidak memakai layout yang sama), **tampil tanpa login**.
- Endpoint: `POST /api/ai/chat` (JSON `{message}`), dibatasi 30 permintaan per menit.
- Jawaban selalu memakai produk yang benar-benar ada di database (etalase aktif, stok tersedia).
  Bila `GOOGLE_AI_API_KEY` diisi, jawaban disusun Google Gemini; bila kosong/gagal, dipakai
  pencarian katalog lokal. Jawaban dibersihkan dari Markdown.
- Chatbot tidak mengarang produk, harga, atau stok di luar data.

### 7.2 Suara jawaban (TTS)
- Centang **Dengarkan jawaban (TTS)** sebelum mengirim pertanyaan.
- Urutan suara: server `POST /api/ai/tts` (ElevenLabs, bila `ELEVENLABS_API_KEY` diisi) → bila
  gagal/kosong, otomatis memakai suara bawaan browser (`speechSynthesis`, bahasa `id-ID`).
- Suara browser membutuhkan volume perangkat menyala dan browser yang mendukung Web Speech API
  (Chrome/Edge). Klik tombol kirim/buka panel dulu agar browser mengizinkan suara.
- Tombol mikrofon memakai Web Speech Recognition (`id-ID`) bila didukung; bila tidak, tombol
  disembunyikan.

### 7.3 Rekomendasi produk
- Memakai Content-Based Filtering (TF-IDF + cosine similarity) dari kategori, tag, nama, dan
  deskripsi produk.
- Hanya menampilkan produk yang tampil di etalase, kemitraan aktif, dan stoknya > 0.

---

## 8. Keamanan, bukti privat, dan phpMyAdmin

- **Bukti bayar, bukti setoran, dan bukti restock** disimpan di disk privat
  (`storage/app/private`) dan hanya dilayani lewat `/bukti/{path}` dengan pemeriksaan hak akses:
  pemilik data, Bakul terkait, Mitra terkait, atau Admin. Coba buka `/storage/...` langsung akan
  ditolak (403).
- **Otorisasi**: middleware peran di setiap grup rute + pemeriksaan kepemilikan di controller.
- **CSRF** aktif di semua form. **XSS**: deskripsi produk dan perjanjian disanitasi dengan allow-list
  tag. Validasi input di tiap form.
- **Unggahan**: tipe dan ukuran dibatasi di `config/zyura.php` (avatar 2 MB, produk 4 MB, bukti
  bayar 4 MB, QRIS 2 MB). Unggah gambar/video berpotongan memvalidasi isi berkas (gambar dengan
  `getimagesize`, video dengan magic bytes dan ekstensi).
- **Upload chunk**: klien memotong berkas per 512 KB (server menerima potongan sampai 2 MB) ke
  `/unggah/potongan`, lalu `/unggah/gabung` menghasilkan token sekali pakai (40 karakter hex).
  Video hanya untuk akun Bakul (maks 80 MB). Token produk dipakai di form Mitra lewat
  `uploaded_images[]`.
- **Proxy** dipercaya hanya dari `127.0.0.1` dan `::1` (Cloudflare Tunnel lokal).
- **phpMyAdmin**: login otomatis hanya untuk permintaan lokal loopback
  (`http://127.0.0.1:8001/phpmyadmin`). Lewat domain `https://zyura01store.web.id/phpmyadmin/`
  wajib login memakai akun `zyura_pma` (dari `.env`), akun root ditolak. Folder `public/phpmyadmin`
  dan data sesi di `storage/phpmyadmin` tidak ikut git. Aktifkan Cloudflare Access untuk lapisan
  kedua (lihat `docs/panduan-akses-cloudflare.md`).
- **Halaman galat** 403/404/500 tersedia dalam bahasa Indonesia.
- **Soft delete** dipakai pada tabel inti agar data tidak hilang permanen secara tak sengaja.

---

## 9. Kesulitan umum dan cara mengatasi

| Gejala | Penyebab | Solusi |
| --- | --- | --- |
| Tampilan domain lebih kecil dari lokal | Zoom browser disimpan per alamat | Tekan Ctrl+0 di tab domain dan tab lokal; keduanya jadi 100% |
| Tombol chatbot tidak ada di domain | Belum login (dulu) / cache | Sekarang chatbot tampil tanpa login; tekan Ctrl+F5 untuk memuat ulang paksa |
| Login berhasil di lokal tetapi tidak di domain | Cookie sesi terpisah per alamat | Masuk ulang lewat `/masuk` di alamat yang dipakai |
| Domain menampilkan 502 Bad Gateway | Server lokal mati atau tunnel mati | Pastikan jendela server terbuka; cek `http://127.0.0.1:8001`; cek layanan `cloudflared` (`sc query cloudflared`) |
| Halaman 419 Page Expired | Token CSRF kedaluwarsa (tab lama) | Muat ulang halaman lalu kirim form lagi |
| Port 8001 sudah dipakai | Server lama masih jalan | Jalankan `matikan-aplikasi.bat`, lalu `jalankan.bat` lagi |
| MariaDB tidak mau start | Proses lama masih memegang data | Jalankan `matikan-aplikasi.bat`; periksa `storage/logs`; jangan hapus folder data |
| Composer gagal (ekstensi) | Ekstensi `mysqli`, `mbstring`, `openssl`, `zip` belum aktif | Aktifkan di `php.ini` lalu coba lagi |
| Unggah gambar gagal | Melebihi 5 MB/gambar atau 8 gambar, atau format salah | Kecilkan gambar; pakai JPG/PNG/WebP; maks 8 gambar |
| Unggah video reels ditolak | Bukan akun Bakul, format bukan MP4/WebM, atau > 80 MB | Masuk sebagai Bakul; konversi ke MP4; perkecil video |
| Unggahan berhenti di tengah | Koneksi putus atau server mati | Muat ulang halaman, pilih ulang berkas, unggah lagi |
| TTS tidak bunyi | Belum centang TTS, volume mati, atau browser memblokir | Centang **Dengarkan jawaban (TTS)**; naikkan volume; klik halaman dulu; pakai Chrome/Edge |
| Chatbot menjawab umum | `GOOGLE_AI_API_KEY` kosong/gagal | Isi kunci di `.env`; bila kosong chatbot tetap menjawab dari katalog lokal |
| Produk tidak muncul di etalase | Kemitraan belum aktif, stok 0, produk nonaktif, atau Bakul menyembunyikan | Aktifkan kemitraan, ajukan restock, centang Tampil di `/bakul/etalase` |
| Checkout gagal "satu pesanan hanya satu toko/Mitra" | Keranjang mencampur produk beda toko/Mitra | Proses checkout terpisah per toko |
| Checkout gagal "harga berubah" | Mitra/Bakul mengubah harga setelah produk masuk keranjang | Setujui harga baru di halaman checkout |
| Tidak bisa checkout karena alamat | Profil/alamat/HP belum lengkap | Lengkapi `/akun/profil` dan `/akun/alamat` |
| Bukti bayar ditolak | Nominal/tujuan tidak sesuai | Baca alasan di detail pesanan, unggah bukti baru |
| Pesanan tidak bisa Diproses | Belum ada bukti terverifikasi | Verifikasi bukti di `/bakul/konfirmasi-bayar` atau `/admin/konfirmasi-bayar` |
| Setoran belum muncul | Pesanan belum Selesai dan belum ada penjualan luar | Selesaikan pesanan atau catat penjualan luar |
| Tidak bisa menandatangani perjanjian | Mitra belum menyetujui atau status bukan `approved` | Tunggu persetujuan Mitra |
| Bakul tidak bisa login | Akun ditangguhkan atau kemitraan berakhir (jadi Pembeli) | Admin cek `/admin/pengguna`; pengguna login sebagai Pembeli atau ajukan kemitraan lagi |
| phpMyAdmin domain minta login | Aturan keamanan domain | Login dengan akun `zyura_pma` dari `.env`; untuk lokal pakai `127.0.0.1:8001/phpmyadmin` |
| Lupa password | Tidak ada reset mandiri untuk semua peran | Admin ubah password lewat `/admin/pengguna/{id}/edit` |
| Data berubah karena eksperimen | Aksi demo mengubah data asli | Hentikan aplikasi, pulihkan dump terakhir (bagian 11) |

---

## 10. Pengujian aplikasi

- Seluruh uji otomatis: `php artisan test` (SQLite `:memory:`, `RefreshDatabase`). Data asli
  MariaDB tidak tersentuh.
- Berkas uji: `tests/Feature/ApplicationTest.php`, `PanelAuditTest.php`, `PerbaikanTahap1Test.php`,
  `PenyelesaianProyekTest.php`, `UnggahBerkasDanReelsTest.php`.
- Yang diuji antara lain: alur peran, kemitraan, restock titip jual, distribusi, retur, pesanan,
  pembayaran, setoran, penjualan luar, chatbot (termasuk akses tanpa login), rekomendasi berstok,
  unggah berpotongan, reels, keamanan bukti privat, halaman galat Indonesia, dan login Google.
- Uji manual blackbox: lihat `docs/panduan-pengujian-blackbox.md`.
- Cek cepat tanpa tes: buka beranda lokal dan domain, login tiap akun demo, lakukan alur di
  bagian 5.

---

## 11. Perawatan, backup, dan pemulihan

Panduan lengkap ada di `docs/panduan-perawatan-aplikasi.md`. Ringkasnya:

**Backup basis data**:
```bash
mkdir -p storage/backups
storage/mysql/engine/bin/mysqldump.exe --protocol=tcp -h 127.0.0.1 -P 3308 -u root \
  --single-transaction zyura01_store > storage/backups/cadangan-$(date +%Y%m%d-%H%M%S).sql
```

**Pemulihan** (hati-hati, menimpa data saat ini): minta persetujuan pemilik data, hentikan
penulisan, lalu impor dump ke database tujuan. Jangan uji pemulihan di database asli tanpa
cadangan terbaru.

**Perawatan rutin**:
- `php artisan optimize:clear` setelah mengubah `.env`, rute, atau view.
- `php artisan migrate --force` hanya untuk migrasi baru (non-destruktif).
- Bersihkan berkas sementara unggahan (`storage/app/chunks`) secara berkala bila menumpuk.
- Cek `storage/logs/laravel.log` bila ada error.
- Simpan dump SQL cadangan di luar folder proyek.

---

## 12. Daftar perintah penting

| Perintah | Gunanya | Aman untuk data asli? |
| --- | --- | --- |
| `jalankan.bat` | Nyalakan MariaDB, server, penjadwal, tunnel, browser | Ya |
| `matikan-aplikasi.bat` | Matikan server, penjadwal, MariaDB dengan aman | Ya |
| `php artisan zyura:setup --no-interaction` | Siapkan database + migrasi baru + seeder bila pengguna kosong | Ya |
| `php artisan migrate --force` | Jalankan migrasi baru | Ya (non-destruktif) |
| `php artisan optimize:clear` | Bersihkan cache config/rute/view | Ya |
| `php artisan test` | Uji otomatis di SQLite memori | Ya |
| `php artisan schedule:work` | Jalankan penjadwal (expire orders tiap 10 menit) | Ya |
| `php artisan zyura:expire-orders` | Batalkan pesanan pending > 24 jam | Ya (mengubah data sesuai aturan) |
| `vendor/bin/pint` | Rapikan format kode PHP | Ya |
| `migrate:fresh`, `db:wipe`, `zyura:setup --fresh`, `db:seed --force` | Menghapus/mengganti data | **TIDAK** |

---

## 13. Daftar alamat halaman (peta URL)

### Publik & pembayaran

| Alamat | Isi |
| --- | --- |
| `/` | Beranda |
| `/produk`, `/kategori/{slug}`, `/produk/{slug}` | Katalog, kategori, detail produk |
| `/toko/{slug}`, `/umkm/{slug}` | Toko Bakul, profil Mitra |
| `/reels`, `/reels/{id}/video` | Feed reels & streaming video |
| `/keranjang`, `/checkout` | Keranjang & checkout |
| `/pesanan/{order}/bayar`, `/pesanan/{order}/status` | Pembayaran & status (tautan bertanda tangan) |
| `/cara-kerja`, `/gabung-bakul`, `/tentang`, `/syarat-ketentuan` | Halaman informasi |
| `/masuk`, `/daftar`, `/gabung-bakul/daftar`, `/mitra/daftar`, `/admin/masuk` | Halaman masuk & daftar |
| `/pilih-peran`, `/menunggu-verifikasi` | Pilih peran, tunggu verifikasi |
| `/api/ai/chat`, `/api/ai/tts` | Endpoint chatbot & suara (30/menit) |
| `/unggah/potongan`, `/unggah/gabung` | Unggah berpotongan (perlu login) |
| `/bukti/{path}` | Bukti privat berizin |

### Pembeli (`/akun`)

`/akun`, `/akun/pesanan`, `/akun/pesanan/{order}`, `/akun/alamat`, `/akun/wishlist`,
`/akun/notifikasi`, `/akun/profil`, `/profil-akun/password`.

### Bakul (`/bakul`)

`/bakul`, `/bakul/kemitraan`, `/bakul/kemitraan/daftar`, `/bakul/kemitraan/{id}`,
`/bakul/kemitraan/{id}/perjanjian`, `/bakul/etalase`, `/bakul/etalase/{id}/status-wa`,
`/bakul/restock`, `/bakul/restock/baru`, `/bakul/retur`, `/bakul/pesanan`, `/bakul/pesanan/{order}`,
`/bakul/konfirmasi-bayar`, `/bakul/setoran`, `/bakul/setoran/{id}`, `/bakul/penjualan-luar`,
`/bakul/reels`, `/bakul/reels/baru`, `/bakul/toko`.

### Mitra (`/mitra`)

`/mitra`, `/mitra/produk`, `/mitra/produk/baru`, `/mitra/produk/{slug}/edit`, `/mitra/kemitraan`,
`/mitra/kemitraan/{id}`, `/mitra/restock`, `/mitra/distribusi`, `/mitra/distribusi/baru`,
`/mitra/retur`, `/mitra/setoran`, `/mitra/setoran/{id}`, `/mitra/pesanan`, `/mitra/pesanan/{order}`,
`/mitra/toko`.

### Admin (`/admin`)

`/admin`, `/admin/pengguna`, `/admin/pengguna/baru`, `/admin/pengguna/{id}/edit`, `/admin/mitra`,
`/admin/bakul`, `/admin/kategori`, `/admin/wilayah`, `/admin/produk`, `/admin/pesanan`,
`/admin/pesanan/{id}`, `/admin/konfirmasi-bayar`, `/admin/setoran`, `/admin/restock`,
`/admin/biaya-layanan`, `/admin/laporan`, `/admin/laporan/ekspor`, `/admin/pengaturan`,
`/admin/basis-data`, `/admin/basis-data/ekspor`, `/admin/basis-data/tabel/{table}`.

---

## 14. Daftar dokumen lain

| Berkas | Isi |
| --- | --- |
| `README.md` | Ringkasan proyek, cara menjalankan, struktur, konfigurasi |
| `docs/BUKU-MANUAL-ZYURA01-STORE.md` | Buku manual lengkap ini |
| `docs/panduan-perawatan-aplikasi.md` | Backup, pemulihan, perawatan, penanganan MariaDB |
| `docs/panduan-demo-sidang.md` | Persiapan dan skenario demo sidang |
| `docs/panduan-akses-cloudflare.md` | Tunnel, Cloudflare Access, Google OAuth |
| `docs/panduan-pengujian-blackbox.md` | Langkah dan hasil uji blackbox |
| `docs/catatan-revisi-proposal.md` | Asumsi, perbedaan proposal, daftar pustaka |

---

Dokumen ini dibuat berdasarkan kode aplikasi ZYURA01 Store di repositori ini. Bila ada
perubahan fitur, perbarui bagian yang terkait.
