# ZYURA01 Store

Platform digital pemasaran dan pemesanan produk UMKM makanan di Kabupaten Brebes dengan model
kemitraan reseller bertingkat: **Mitra UMKM → Bakul Ingser → Pembeli**.

Dibangun dengan **Laravel 12 · Blade · CSS vanilla · MySQL/MariaDB**. Tanpa Vite, tanpa Node.js, dan
tanpa ketergantungan pada Laragon/XAMPP — database sudah dibawa di dalam proyek
(`storage/mysql`) dan menyala otomatis saat proyek dijalankan.

---

## 1. Empat peran

| Peran (kode) | Posisi | Tugas utama | Panel |
| --- | --- | --- | --- |
| **Admin Web** (`super_admin`) | Pengawas platform | Kelola akun, mitra, bakul, kategori, wilayah, produk, pesanan, konfirmasi pembayaran, setoran, biaya layanan, pengaturan, cadangan basis data | `/admin` |
| **Mitra UMKM** (`mitra`) | Pemilik merek & pemasok barang | Kelola produk + opsi harga, setujui/undang Bakul, distribusi stok, tagih setoran | `/mitra` |
| **Bakul Ingser** (`bakul`) | Penjual di bawah Mitra | Ajukan kemitraan, minta restock, jual ke Pembeli lewat etalase sendiri, setor harga dasar ke Mitra | `/bakul` |
| **Pembeli** (`pembeli`) | Pelanggan akhir | Belanja di etalase Bakul, checkout, konfirmasi pembayaran, ulasan, ajukan diri jadi Bakul | `/akun` |

Aturan isolasi data: **Pembeli adalah urusan Bakul, Bakul adalah urusan Mitra, Mitra adalah urusan Admin Web.**
Harga publik selalu harga jual etalase Bakul; harga dasar (modal) Mitra tidak pernah tampil ke Pembeli.

### Pendaftaran terpisah

| Halaman | Menghasilkan |
| --- | --- |
| `/daftar` | Akun **Pembeli** |
| `/gabung-bakul/daftar` | Akun **Bakul Ingser** (boleh langsung memilih Mitra) |
| `/mitra/daftar` | Akun **Mitra UMKM** (profil usaha menunggu verifikasi Admin) |

Pembeli yang kemitraannya disetujui Mitra tetap bisa belanja. Saat login berikutnya ia memilih masuk
sebagai **Bakul** atau **Pembeli** di `/pilih-peran`; akun yang tidak memilih berjalan sebagai Pembeli.
Bila semua kemitraan berakhir, akun kembali menjadi Pembeli.

---

## 2. Alur bisnis inti

```
Mitra UMKM ──(distribusi stok)──► Bakul Ingser ──(jual)──► Pembeli
     ▲                                  │                     │
     │                                  │                     ▼
     └────── setoran harga dasar ◄──────┘            konfirmasi pembayaran
```

### a. Kemitraan (`partnerships`)
1. Bakul mengajukan kemitraan ke Mitra (`/bakul/kemitraan/daftar`).
2. Mitra menyetujui (`/mitra/kemitraan`), lalu Bakul menandatangani perjanjian digital.
3. Status: `pending → approved → active`. Satu Bakul boleh bermitra dengan banyak Mitra.

### b. Restock (`restock_requests`)
1. Bakul mengajukan jumlah restock (`/bakul/restock/baru`).
2. Mitra menyetujui → stok gudang Mitra berkurang, stok etalase Bakul bertambah.
3. Mitra **tidak** bisa mengirim barang sepihak; selalu lewat permintaan Bakul.

### c. Distribusi (`distributions`) & stok
Mitra dapat mendistribusikan stok langsung ke Bakul yang sudah aktif (`/mitra/distribusi`).
Setiap pergerakan stok dicatat di `stock_movements` (`in_mitra`, `out_distribution`, `out_sale`, `adjustment`).

### d. Pesanan (`orders`)
1. Pembeli menambah produk **etalase Bakul** ke keranjang.
2. Checkout membuat pesanan + snapshot alamat, harga dasar, harga jual, dan memotong stok Bakul.
3. Status pesanan: `pending_payment → waiting_confirmation → processing → shipped → completed`,
   dengan `cancelled` selama belum diproses. Transisi divalidasi `Order::TRANSITIONS`.
4. Pembatalan mengembalikan stok Bakul dan mencatat mutasi `adjustment`.

### e. Pembayaran manual (`payment_confirmations`)
Pembeli mengunggah bukti transfer/QRIS/e-wallet → Bakul atau Admin memverifikasi satu klik
(`verified` / `rejected`). Verifikasi mengubah pesanan ke `processing` dan mencatat
`platform_fee_transactions` (biaya layanan Rp 500–5.000, proporsional terhadap nilai transaksi).

### f. Setoran (`settlements`)
Setelah pesanan `completed`, sistem membuat setoran: Bakul menyetor **harga dasar** barang yang
terjual ke Mitra. Mitra memverifikasi pembayaran setoran per baris (`settlement_payments`).

---

## 3. Menjalankan proyek

**Kebutuhan:** PHP 8.2+ (ekstensi `mysqli`, `mbstring`, `openssl`, `zip`) dan Composer.
Node.js tidak diperlukan, dan XAMPP/Laragon tidak perlu dibuka.

MariaDB portabel milik proyek ada di `storage/mysql/engine` dengan data di
`storage/mysql/data` (port **3308**, diatur `DB_PORT` pada `.env`). Bila folder mesin
belum ada (mis. hasil clone baru), letakkan distribusi MariaDB/MySQL portable di
`storage/mysql/engine` atau arahkan `ZYURA_MYSQL_BASEDIR` ke instalasi MySQL yang ada.
Database dinyalakan otomatis oleh `App\Services\DatabaseRunner` saat perintah artisan
dijalankan, jadi `php artisan migrate` di terminal baru langsung berhasil.

```bash
composer install
composer run dev
```

`composer run dev` menjalankan `php artisan zyura:setup` lalu server di <http://127.0.0.1:8001>.
Perintah `zyura:setup` akan:

1. menyalin `.env.example` → `.env` bila belum ada,
2. menyalakan MariaDB proyek (`storage/mysql`) bila belum berjalan,
3. membuat database dari kredensial `DB_*` bila belum ada,
4. menjalankan migrasi,
5. mengisi data demo hanya bila tabel `users` masih kosong,
6. menautkan `storage` (`public/storage`) bila filesystem mendukung symlink.

Perintah terpisah:

```bash
php artisan zyura:setup            # siapkan database + migrasi + seeder
php artisan zyura:setup --fresh    # hapus semua tabel, migrasi & seed ulang (DATA HILANG)
php artisan migrate --force
php artisan db:seed --force        # seed mem-truncate tabel lebih dulu
php artisan serve --host=127.0.0.1 --port=8001
```

### phpMyAdmin portabel

Distribusi phpMyAdmin 5.2.3 ada di `public/phpmyadmin`, jadi tidak perlu Laragon/XAMPP:

- Buka <http://127.0.0.1:8001/phpmyadmin> (rute `/phpmyadmin` mengarah ke `index.php`).
- Login memakai akun MySQL di `.env` (lokal: `root` tanpa password, port `DB_PORT` = 3308).
- `config.inc.php` membaca `DB_HOST`, `DB_PORT`, `DB_USERNAME`, dan `DB_PASSWORD` dari `.env`,
  baik lokal maupun hosting.
- `blowfish_secret` diturunkan dari `APP_KEY`, bukan ditulis mentah di repo.
- Sesi PHP diarahkan ke `public/phpmyadmin/tmp/sessions` agar tidak bergantung pada `session.save_path` sistem.
- Folder `tmp/` dan konfigurasi lokal tidak untuk di-commit isinya.

### Akun demo

| Peran | Login | Password |
| --- | --- | --- |
| Admin Web | `zyura01store@gmail.com` (halaman `/admin/masuk`) | `admin123` |
| Mitra UMKM | `mitra@zyura01.test` | `password` |
| Bakul Ingser | `bakul@zyura01.test` | `password` |
| Pembeli | `pembeli@zyura01.test` | `password` |

Password di-hash otomatis (cast `hashed`). Email disimpan terenkripsi (`encrypted`) dengan
sidik `email_hash` HMAC-SHA-256 dari `APP_KEY` untuk login, pencarian, dan cek duplikat.

---

## 4. Struktur direktori

```
app/
  Console/Commands/ZyuraSetup.php     penyiapan database sekali jalan
  Http/Controllers/
    Admin/ Mitra/ Bakul/ Buyer/       controller per peran
    PublicSite/                       beranda, katalog, toko, keranjang, checkout, pembayaran
    Auth/                             login, registrasi per peran, Google OAuth, pilih peran
  Http/Middleware/                    admin, mitra, bakul, verified_account, profile.complete
  Models/                             32 model Eloquent (users, produk, kemitraan, pesanan, setoran, ...)
  Services/                           aturan bisnis: Order, Stock, Partnership, Restock,
                                      Settlement, PaymentConfirmation, Notification, Profile, Setting
  Support/                            helper global & data grafik
config/zyura.php                      satu sumber aturan domain (peran, status, biaya, kurir, unggahan)
database/migrations/                  skema (13 migrasi)
database/seeders/                     data demo lengkap (2 Mitra, 2 Bakul, 1 Pembeli, 14 produk, 5 pesanan)
resources/views/                      93 halaman Blade (public, panel per peran, email)
public/assets/                        CSS & JS tanpa build step
public/phpmyadmin/                    phpMyAdmin portabel
routes/web.php                        160 rute, dikelompokkan per peran
tests/Feature/ApplicationTest.php     uji asap: halaman publik, auth, peran, checkout, stok
```

---

## 5. Keamanan & kualitas

- **Otorisasi berlapis**: middleware peran di setiap grup rute + pengecekan kepemilikan data
  (`abort_unless($model->user_id === $request->user()->id, 403)`) di controller.
- **CSRF** aktif pada seluruh form (Blade `@csrf`), validasi input memakai Form Request/`validate()`.
- **XSS**: deskripsi produk & perjanjian disanitasi dengan `html_clean()` (allow-list tag, `href` aman).
- **Upload**: tipe & ukuran dibatasi lewat `config/zyura.php` (avatar, produk, bukti bayar, QRIS).
- **Panel basis data** admin hanya membaca lewat query builder; tidak ada kotak SQL bebas.
- **Test**: `php artisan test` (SQLite in-memory, `RefreshDatabase`).
- **Format kode**: `vendor/bin/pint`.

---

## 6. Konfigurasi

Semua pengaturan lingkungan ada di `.env`; default domain ada di `config/zyura.php`.

| Grup | Variabel |
| --- | --- |
| Aplikasi | `APP_NAME`, `APP_URL`, `APP_TIMEZONE`, `APP_LOCALE` |
| Database | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` |
| Sesi/cache/queue | `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` |
| Email | `MAIL_*` (SMTP Gmail, setiap perubahan status tercatat di `email_logs`) |
| Login Google | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` |
| Pembayaran | Manual terverifikasi (tanpa gateway pihak ketiga) |

Biaya layanan dapat diatur lewat `PLATFORM_FEE_MIN` / `PLATFORM_FEE_MAX` (default 500–5.000).

---

## 7. Catatan tampilan

- Semua tabel panel memakai pagination dan filter; halaman detail memakai slug
  (`/umkm/{slug}`, `/toko/{slug}`, `/produk/{slug}`, `/kategori/{slug}`).
- Nomor pesanan memakai format `ZYR-YYMMDD-XXXXXX`; nomor setoran punya generator sendiri.
- Navigasi memakai prefetch/swap progresif di `public/assets/js/zyura.js` (tetap berfungsi tanpa JS).
- `deploy/` berisi konfigurasi server opsional (Apache/FrankenPHP) yang spesifik mesin pengembang;
  bukan bagian dari kebutuhan menjalankan aplikasi sehari-hari.
