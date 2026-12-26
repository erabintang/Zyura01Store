# ZYURA01 Store

Platform digital pemasaran dan pemesanan produk UMKM makanan di Kabupaten Brebes dengan model
kemitraan bertingkat: **Mitra UMKM → Bakul Ingser → Pembeli**.

Dibangun dengan **Laravel 12 · Blade · CSS vanilla · MySQL/MariaDB**. Tanpa Vite, tanpa Node.js.
Database MariaDB portabel sudah dibawa di dalam proyek (`storage/mysql`) dan dinyalakan oleh
aplikasi saat dijalankan.

---

## 1. Empat peran

| Peran (kode) | Posisi | Tugas utama | Panel |
| --- | --- | --- | --- |
| **Admin Web** (`super_admin`) | Pengawas platform | Kelola akun, mitra, bakul, kategori, wilayah, produk, pesanan, konfirmasi pembayaran, setoran, biaya layanan, pengaturan, pantau basis data | `/admin` |
| **Mitra UMKM** (`mitra`) | Pemilik merek & pemasok barang | Kelola produk + opsi harga, setujui/undang Bakul, distribusi/restock titip jual, setujui retur, tagih setoran | `/mitra` |
| **Bakul Ingser** (`bakul`) | Penjual di bawah Mitra | Ajukan kemitraan, minta restock, jual lewat etalase & penjualan luar website, ajukan retur, setor harga dasar ke Mitra | `/bakul` |
| **Pembeli** (`pembeli`) | Pelanggan akhir | Belanja di etalase Bakul, checkout, konfirmasi pembayaran, ulasan, ajukan diri jadi Bakul | `/akun` |

Isolasi data: **Pembeli adalah urusan Bakul, Bakul adalah urusan Mitra, Mitra adalah urusan Admin Web.**
Harga publik selalu harga jual etalase Bakul; harga dasar (modal) Mitra tidak tampil ke Pembeli.

### Pendaftaran terpisah

| Halaman | Menghasilkan |
| --- | --- |
| `/daftar` | Akun **Pembeli** |
| `/gabung-bakul/daftar` | Akun **Bakul Ingser** (boleh langsung memilih Mitra) |
| `/mitra/daftar` | Akun **Mitra UMKM** (profil usaha menunggu verifikasi Admin) |

Pembeli yang kemitraannya disetujui Mitra tetap bisa belanja. Saat login berikutnya ia memilih masuk
sebagai **Bakul** atau **Pembeli** di `/pilih-peran`. Bila semua kemitraan berakhir, akun kembali
menjadi Pembeli.

---

## 2. Alur bisnis inti

```
Mitra UMKM ──(titip jual / distribusi stok)──► Bakul Ingser ──(jual)──► Pembeli
     ▲                                              │                      │
     │                                              │                      ▼
     └────── setoran harga dasar (barang laku) ◄────┘            konfirmasi pembayaran
```

### a. Kemitraan (`partnerships`)
1. Bakul mengajukan kemitraan ke Mitra (`/bakul/kemitraan/daftar`).
2. Mitra menyetujui (`/mitra/kemitraan`), lalu Bakul menandatangani perjanjian digital.
3. Status: `pending → approved → active`. Satu Bakul boleh bermitra dengan banyak Mitra.

### b. Restock titip jual (`restock_requests`) — **konsinyasi**
1. Bakul mengajukan jumlah restock (`/bakul/restock/baru`).
2. Mitra menyetujui → stok gudang Mitra berkurang, stok etalase Bakul bertambah **tanpa
   pembayaran di muka dari Bakul**.
3. Mitra **tidak** bisa mengirim barang sepihak; selalu lewat permintaan Bakul.

### c. Distribusi (`distributions`), retur (`stock_returns`), & stok
- Mitra dapat mendistribusikan stok langsung ke Bakul aktif (`/mitra/distribusi`).
- Bakul dapat mengajukan **retur titip jual** (`/bakul/retur`); Mitra menyetujui/menolak di
  `/mitra/retur`. Bila disetujui, stok kembali ke Mitra.
- Setiap pergerakan stok dicatat di `stock_movements`.

### d. Pesanan (`orders`)
1. Pembeli menambah produk **etalase Bakul** ke keranjang.
2. Checkout membuat pesanan + snapshot alamat, harga dasar, harga jual, dan memotong stok Bakul.
3. Status: `pending_payment → waiting_confirmation → processing → shipped → completed`,
   dengan `cancelled` selama belum diproses. Transisi divalidasi `Order::TRANSITIONS`.
4. Pembatalan mengembalikan stok Bakul dan mencatat mutasi `adjustment`.
5. Scheduler `zyura:expire-orders` (setiap 10 menit) membatalkan `pending_payment` yang lewat
   24 jam dan mengembalikan stoknya.

### e. Pembayaran manual (`payment_confirmations`)
Pembeli mengunggah bukti transfer/QRIS/e-wallet → Bakul atau Admin memverifikasi
(`verified` / `rejected`). Verifikasi mengubah pesanan ke `processing` dan mencatat
`platform_fee_transactions`. Biaya layanan **linear Rp 500–Rp 5.000** (proporsional nilai
transaksi; ambang Rp 500.000), dapat diatur lewat `PLATFORM_FEE_MIN` / `PLATFORM_FEE_MAX`.

**Bukti bayar, bukti setoran, dan bukti restock** disimpan di disk privat (`storage/app/private`)
dan hanya bisa dibuka pihak berhak lewat rute `/bukti/{path}` (pemilik, Bakul terkait, Mitra
terkait, atau Admin).

### f. Penjualan luar website (`offline_sales`)
Bakul dapat mencatat penjualan yang terjadi di luar website (WhatsApp/tunai/lainnya) lewat
`/bakul/penjualan-luar`. Stok etalase berkurang dan kewajiban harga dasar ke Mitra masuk ke
setoran.

### g. Setoran (`settlements`)
Setelah pesanan `completed` (atau ada penjualan luar), sistem membuat/menambah setoran: Bakul
menyetor **harga dasar** barang yang terjual ke Mitra. Mitra memverifikasi pembayaran setoran
per baris (`settlement_payments`). Dasbor Bakul menampilkan ringkasan per Mitra (stok, barang
laku, utang setoran, jatuh tempo).

### h. Promosi Status WA
Bakul dapat membuka `/bakul/etalase/{resellerProduct}/status-wa` untuk melihat foto, harga, dan
teks siap salin guna promosi di WhatsApp.

### i. Chatbot & rekomendasi
Chatbot (`AiAssistantService`) memakai produk dari basis data + fallback lokal dan mengeluarkan
teks bersih tanpa Markdown. Tombol chatbot tampil untuk semua pengunjung (tanpa wajib login);
endpoint `/api/ai/chat` dan `/api/ai/tts` dibatasi 30 permintaan per menit. Bila layanan TTS server
belum diatur/gagal, jawaban dibacakan dengan suara bawaan browser (Web Speech API `id-ID`).
Rekomendasi memakai **Content-Based Filtering (TF-IDF + cosine)** dan hanya menampilkan produk
berstok.

### j. Unggah berkas berpotongan (chunk)
Gambar produk Mitra (maks 8 × 5 MB) dan video reels Bakul (maks 80 MB) diunggah per potongan
512 KB ke `/unggah/potongan`, lalu digabung di `/unggah/gabung` yang menghasilkan token sekali
pakai untuk formulir. Video hanya diterima untuk akun Bakul. Form produk juga tetap mendukung
unggah biasa bila JavaScript nonaktif.

### k. Reels promosi Bakul
Bakul membuat reels lewat `/bakul/reels` (video MP4/WebM, deskripsi wajib, menandai 1–6 produk
miliknya sendiri). Video aktif tampil di `/reels` dengan gulir vertikal ala media sosial, suara
bisa dinyalakan lewat tombol, deskripsi, kartu produk, dan tautan toko. Video distream lewat
`/reels/{reel}/video` dengan dukungan Range.

---

## 3. Menjalankan proyek

**Kebutuhan:** PHP 8.2+ (ekstensi `mysqli`, `mbstring`, `openssl`, `zip`) dan Composer.
Node.js dan XAMPP/Laragon tidak diperlukan.

### Cara termudah (Windows)

Klik dua kali **`jalankan.bat`** di akar proyek. Skrip akan:

1. memeriksa PHP dan menyalin `.env.example` → `.env` bila `.env` belum ada;
2. menjalankan `composer install` bila `vendor` belum ada;
3. menjalankan `php artisan zyura:setup --no-interaction` (menyalakan MariaDB portabel, membuat
   database bila belum ada, migrasi, seeder hanya bila tabel pengguna kosong);
4. memastikan MariaDB hidup di `127.0.0.1:3308`;
5. menyalakan penjadwal `php artisan schedule:work` di jendela terpisah;
6. menyalakan layanan tunnel Cloudflare bila belum berjalan (bila dijalankan sebagai
   Administrator) dan server `http://127.0.0.1:8001` di jendela **"Server ZYURA01 Store"**;
7. membuka browser ke <http://127.0.0.1:8001>.

Untuk mematikan semua dengan aman, klik dua kali **`matikan-aplikasi.bat`** (menghentikan server,
penjadwal, lalu menjalankan `mysqladmin shutdown` pada MariaDB).

### Cara manual / pengembang

MariaDB portabel ada di `storage/mysql/engine` dengan data di `storage/mysql/data` (port **3308**,
`DB_PORT` di `.env`). `App\Services\DatabaseRunner` menyalakan MariaDB otomatis saat perintah
artisan dijalankan. Bila folder mesin belum ada (mis. hasil clone baru), letakkan distribusi
MariaDB/MySQL portable di `storage/mysql/engine` atau arahkan `ZYURA_MYSQL_BASEDIR` ke instalasi
MySQL yang ada.

```bash
composer install
php artisan zyura:setup            # siapkan database + migrasi + seeder (aman untuk data yang ada)
php artisan serve --host=127.0.0.1 --port=8001
# di terminal lain, bila perlu penjadwal:
php artisan schedule:work
```

Perintah penting (berhati-hati dengan yang destruktif):

```bash
php artisan zyura:setup --no-interaction   # aman: migrasi baru saja, seeder hanya jika pengguna kosong
php artisan migrate --force                # jalankan migrasi baru (non-destruktif)
php artisan test                           # uji otomatis (SQLite :memory:, tidak menyentuh data asli)
php artisan optimize:clear                 # bersihkan cache
```

> **Jangan** menjalankan `migrate:fresh`, `db:wipe`, `DROP DATABASE`, `zyura:setup --fresh`,
> atau `db:seed --force` pada database asli karena menghapus/mengganti data. Jangan mematikan
> `mysqld.exe` paksa dari Task Manager; gunakan `matikan-aplikasi.bat`.

### phpMyAdmin portabel

Distribusi phpMyAdmin 5.2.3 ada di `public/phpmyadmin`:

- Lokal: buka <http://127.0.0.1:8001/phpmyadmin>. Login otomatis sebagai `root` tanpa sandi
  **hanya bila** host permintaan `127.0.0.1`/`localhost`/`::1` **dan** koneksi dari loopback.
- Domain publik: `https://zyura01store.web.id/phpmyadmin/` **wajib login** memakai akun MariaDB
  khusus proyek `PHPMYADMIN_DB_USER` (default `zyura_pma`) dan `PHPMYADMIN_DB_PASSWORD` di `.env`;
  akun `root` ditolak di jalur domain.
- `config.inc.php` membaca `DB_HOST`, `DB_PORT`, `PHPMYADMIN_DB_USER`, dan
  `PHPMYADMIN_DB_PASSWORD` dari `.env`; `blowfish_secret` diturunkan dari `APP_KEY`.
- Sesi dan berkas sementara phpMyAdmin disimpan di `storage/phpmyadmin/` (di luar `public/`,
  di-gitignore). Folder `public/phpmyadmin/` sendiri juga di-gitignore (alat pihak ketiga).
- Klaim keamanan domain diverifikasi lewat header Host dan akses domain: form login muncul,
  data tidak bocor sebelum login. Untuk perlindungan lapisan kedua, aktifkan **Cloudflare Access**
  pada `/phpmyadmin*` (lihat `docs/panduan-akses-cloudflare.md`).

### Akun demo

| Peran | Login | Password |
| --- | --- | --- |
| Admin Web | `zyura01store@gmail.com` (halaman `/admin/masuk`) | `admin123` |
| Mitra UMKM | `mitra@zyura01.test` | `password` |
| Bakul Ingser | `bakul@zyura01.test` | `password` |
| Pembeli | `pembeli@zyura01.test` | `password` |

Password di-hash otomatis (cast `hashed`). Email disimpan terenkripsi (`encrypted`) dengan sidik
`email_hash` HMAC-SHA-256 dari `APP_KEY` untuk login, pencarian, dan cek duplikat.

---

## 4. Struktur direktori

```
app/
  Console/Commands/
    ZyuraSetup.php                    penyiapan database/migrasi/data awal
    ExpireOrdersCommand.php           pembatalan pesanan kedaluwarsa
  Http/Controllers/
    Admin/ Mitra/ Bakul/ Buyer/       controller per peran
    PublicSite/                       beranda, katalog, toko, keranjang, checkout, pembayaran
    Auth/                             login, registrasi per peran, Google OAuth, pilih peran
    ProofController.php               penyaji bukti privat berotorisasi (/bukti/{path})
    StorageController.php             penyaji berkas publik (/storage/{path})
  Http/Middleware/                    admin, mitra, bakul, verified_account, profile.complete
  Models/                             35 model Eloquent (users, produk, kemitraan, pesanan,
                                      setoran, retur stok, penjualan luar, ...)
  Services/                           Order, Stock, Partnership, Restock, Settlement,
                                      PaymentConfirmation, Notification, Profile, Setting,
                                      OfflineSale, ProofStorage, AiAssistant, Recommendation,
                                      DatabaseRunner
  Support/                            helper global (termasuk relative_url, public_email_url)
config/zyura.php                      aturan domain (peran, status, biaya, kurir, unggahan, public_url)
database/migrations/                  22 migrasi
database/seeders/                     data demo lengkap (2 Mitra, 2 Bakul, 1 Pembeli, 14 produk, 5 pesanan)
resources/views/                      107 halaman Blade (publik, panel per peran, email, galat)
public/assets/                        CSS & JS tanpa build step
public/phpmyadmin/                    phpMyAdmin portabel (di-gitignore)
routes/web.php                        176 rute, dikelompokkan per peran
routes/console.php                    jadwal zyura:expire-orders tiap 10 menit
tests/Feature/                        5 berkas uji fitur (ApplicationTest, PanelAuditTest,
                                      PerbaikanTahap1Test, PenyelesaianProyekTest,
                                      UnggahBerkasDanReelsTest)
konfigurasi-server/                   contoh konfigurasi server opsional:
  apache/httpd.conf                   Apache (spesifik mesin pengembang)
  frankenphp/Caddyfile + README.md    FrankenPHP/Octane
jalankan.bat                          menyalakan MariaDB, aplikasi, penjadwal, tunnel, browser
matikan-aplikasi.bat                  mematikan server, penjadwal, dan MariaDB dengan aman
docs/
  BUKU-MANUAL-ZYURA01-STORE.md        buku manual lengkap semua peran & alur bisnis
  panduan-pengujian-blackbox.md       hasil & langkah uji blackbox
  panduan-perawatan-aplikasi.md       backup, pemulihan, perawatan, penanganan MariaDB
  panduan-demo-sidang.md              skenario & persiapan demo
  panduan-akses-cloudflare.md         tunnel, Cloudflare Access, OAuth Google
  catatan-revisi-proposal.md          asumsi & perbedaan proposal + daftar pustaka
```

`konfigurasi-server/` berisi contoh konfigurasi Apache (`apache/httpd.conf`) dan FrankenPHP
(`frankenphp/Caddyfile`) yang sifatnya opsional dan spesifik mesin pengembang; bukan kebutuhan
menjalankan aplikasi sehari-hari (cukup `jalankan.bat`).

---

## 5. Keamanan & kualitas

- **Otorisasi berlapis**: middleware peran di setiap grup rute + pengecekan kepemilikan data
  di controller.
- **CSRF** aktif pada seluruh form (Blade `@csrf`), validasi input memakai Form Request/`validate()`.
- **XSS**: deskripsi produk & perjanjian disanitasi dengan `html_clean()` (allow-list tag, `href` aman).
- **Upload**: tipe & ukuran dibatasi lewat `config/zyura.php` (avatar, produk, bukti bayar, QRIS);
  bukti pembayaran/setoran/restock disimpan di disk privat dan dilayani lewat `/bukti/{path}`
  dengan otorisasi.
- **Proxy**: `trustProxies` dibatasi hanya `127.0.0.1` dan `::1` (Cloudflare Tunnel lokal).
- **phpMyAdmin**: login otomatis hanya untuk permintaan loopback lokal; domain wajib login
  sebagai `zyura_pma` (bukan root); sesi/tmp di luar `public/`; `setup/` dan `tmp/` bawaan
  dihapus dari folder publik.
- **Panel basis data admin** hanya membaca lewat query builder; tidak ada kotak SQL bebas.
- **Halaman galat** 403/404/500 tersedia dalam bahasa Indonesia.
- **Test**: `php artisan test` — 5 berkas uji fitur, **38 test lulus (285 assertion)** pada
  SQLite `:memory:` (`RefreshDatabase`); tidak menyentuh data asli.
- **Format kode**: `vendor/bin/pint`.

---

## 6. Konfigurasi

Semua pengaturan lingkungan ada di `.env`; default domain ada di `config/zyura.php`.

| Grup | Variabel |
| --- | --- |
| Aplikasi | `APP_NAME`, `APP_URL`, `APP_TIMEZONE`, `APP_LOCALE`, `APP_DEBUG=false` |
| Alamat publik email | `PUBLIC_URL` (default `https://zyura01store.web.id`; tautan notifikasi web tetap relatif) |
| Database | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` |
| MariaDB portabel | `ZYURA_DB_AUTOSTART`, `ZYURA_MYSQL_BASEDIR`, `ZYURA_MYSQL_DATADIR` |
| Sesi/cache/queue | `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` |
| Email | `MAIL_*` (SMTP Gmail; setiap perubahan status tercatat di `email_logs`) |
| Login Google | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` |
| phpMyAdmin domain | `PHPMYADMIN_DB_USER`, `PHPMYADMIN_DB_PASSWORD` (rahasia; jangan dibagikan) |
| Pembayaran | Manual terverifikasi (tanpa gateway pihak ketiga) |
| Asisten AI (opsional) | `GOOGLE_AI_API_KEY`, `GOOGLE_AI_MODEL`, `ELEVENLABS_API_KEY` |

Biaya layanan diatur lewat `PLATFORM_FEE_MIN` / `PLATFORM_FEE_MAX` (default 500–5.000).
`.env`, `.env.bak-*`, `storage/mysql`, dan dump cadangan tidak ikut di-commit (lihat `.gitignore`).

---

## 7. Catatan tampilan & operasional

- Semua tabel panel memakai pagination dan filter; halaman detail memakai slug
  (`/umkm/{slug}`, `/toko/{slug}`, `/produk/{slug}`, `/kategori/{slug}`).
- Nomor pesanan memakai format `ZYR-YYMMDD-XXXXXX`; nomor setoran punya generator sendiri.
- Navigasi memakai prefetch/swap progresif di `public/assets/js/zyura.js` (tetap berfungsi tanpa JS).
- Tampilan ponsel sudah disesuaikan (CSS responsif); tombol chatbot tidak menutupi konten.
- Bila `public/storage` tidak bisa dibuat (umum di Windows tanpa hak symlink), berkas publik
  tetap dilayani rute `/storage/{path}`.
- Untuk panduan lengkap semua peran, alur bisnis, dan cara memakai aplikasi, buka
  **`docs/BUKU-MANUAL-ZYURA01-STORE.md`**. Panduan operasional lain (backup, demo, tunnel) ada di
  folder `docs/`.
